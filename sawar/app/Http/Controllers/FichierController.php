<?php

namespace App\Http\Controllers;

use App\Models\Fichier;
use App\Models\FichierUtilisateur;
use App\Models\Projet;
use App\Models\Organisation;
use Illuminate\Http\Request;
use Google\Cloud\Storage\StorageClient;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Class FichierController
 *
 * Gère les opérations sur les fichiers IFC : listing, upload, suppression,
 * droits d'accès utilisateurs, conversion et stockage Firebase.
 */
class FichierController extends BaseController
{
    /**
     * Modèle lié à ce contrôleur.
     * @var string
     */
    protected string $model = Fichier::class;

    /**
     * Affiche la page d’un fichier avec la liste des utilisateurs et leurs droits.
     *
     * @param string $id ID du fichier
     * @return \Illuminate\Contracts\View\View
     */
    public function fileIndex($id)
    {
        if (session('user')['role'] === 'technicien')
        {
            abort(403, "Vous n'avez pas l'authorisation d'accéder à cette page");
        }

        $data = Fichier::getUtilisateursAvecDroits($id);
        return view('pages.files.index', ["data" => $data]);
    }

    /**
     * Liste les fichiers d’un projet accessibles à l’utilisateur courant.
     * Ajoute les droits et dates d’accès.
     *
     * @param string $projectId ID du projet
     * @return \Illuminate\Http\JsonResponse
     */
    public function listFiles($projectId)
    {
        $user = session('user');
        $fichiers = Fichier::where("projet", "==", $projectId)->getResults();
      
        // Récupère les droits de l'utilisateur
        $droits = FichierUtilisateur::where("utilisateur", "==", $user["id"])->getResults();

        // Indexe les droits par ID de fichier
        $droitsParFichier = [];
        foreach ($droits as $droit) {
            $droitsParFichier[$droit['fichier']] = [
                'droit' => $droit['droit'],
                'date_creation' => $droit['date_creation']
            ];
        }

        // Ajoute la date de création à chaque fichier
        foreach ($fichiers as &$fichier) {
            $fichier['date_creation'] = $droitsParFichier[$fichier['id']]['date_creation'] ?? null;
            $fichier['droit'] = $droitsParFichier[$fichier['id']]['droit'] ?? null;
        }

        return response()->json(array_values($fichiers));
    }

    /**
     * Affiche les données d’un fichier si l’utilisateur a les droits de lecture.
     *
     * @param string $id ID du fichier
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $user = session('user');
      
        $droit = FichierUtilisateur::where("utilisateur", "==", $user["id"])
            ->where("fichier", "==", $id)
            ->first();

        // vérifier que l'utilisateur le droit de lire (droit de lecture = 'read')
        $canReadFile = isset($droit) && in_array('read', $droit['droit']);

        if (!$canReadFile) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

            $fichier = Fichier::find($id);
        return $fichier
            ? response()->json($fichier)
            : response()->json(['error' => 'File not found'], 404);
            }

    /**
     * Supprime un fichier si l’utilisateur a le droit « delete ».
     *
     * @param string $id ID du fichier
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        $user = session('user');
      
        $droit = FichierUtilisateur::where("utilisateur", "==", $user["id"])
            ->where("fichier", "==", $id)
            ->first();

        // vérifier que l'utilisateur le droit de lire (droit de suppression = 'delete')
        $canDeleteFile = isset($droit) && in_array('delete', $droit['droit']);

        if (!$canDeleteFile) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $fichier = Fichier::find($id);

        if (!$fichier) {
            return response()->json(['error' => 'File not found'], 404);
        }

        // === Suppression dans Firebase Storage ===
        try {
            $path = $fichier['chemin_acces'] ?? '';
            $storagePath = str_replace("gs://bucket/fichiers/", "", $path);

            $storage = new StorageClient([
                'keyFilePath' => config('firebase.credentials'),
            ]);
            $bucket = $storage->bucket(config('firebase.storage_bucket'));
            $object = $bucket->object($storagePath);

            if ($object->exists()) {
                $object->delete();
            }
        } catch (\Exception $e) {
            return response()->json(['error' => 'Firebase deletion failed: ' . $e->getMessage()], 500);
        }

        // === Suppression de la collection fichier_utilisateur ===
        $liens = fichierUtilisateur::where("fichier", "==", $id)->getResults();

        foreach ($liens as $lien) {
            // Vérifie que 'id' existe avant d'appeler la suppression
            if (isset($lien['id'])) {
                fichierUtilisateur::delete($lien['id']);
            } else {
                Log::error("Impossible de supprimer, champ 'id' manquant dans le lien Firestore : ", $lien);
            }
        }

        // === Suppression du fichier Firestore ===
        Fichier::delete($id);

        return response()->json(['message' => 'File deleted successfully']);
    }

    /**
     * Met à jour les droits des utilisateurs sur un fichier.
     *
     * @param Request $request Contient un tableau d'utilisateurs et leurs droits
     * @param string  $id      ID du fichier
     * @return \Illuminate\Http\JsonResponse
     */

    public function update(Request $request, $id)
    {
        $droits = $request->all();

        try {
            foreach ($droits as $entry) {
                if (!isset($entry['user_id'])) continue;
                FichierUtilisateur::mettreAJourDroits($id, $entry['user_id'], $entry['droits'] ?? []);
            }

            return response()->json(['success' => true, 'message' => 'Droits mis à jour avec succès.']);
        } catch (\Exception $e) {
            Log::error("Erreur update droits fichier [$id] : " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erreur lors de la mise à jour.'], 500);
        }
    }

    /**
     * Upload d'un fichier 3D vers Firebase Storage.
     * 
     * @param Request $request Données du formulaire
     * @param string  $projectId ID du projet
     * @return \Illuminate\Http\JsonResponse
     */
    public function upload(Request $request, $projectId)
    {
        Log::info("Début de l'upload...");

        try {
            try {
                $this->validateUpload($request);
            } catch (ValidationException $e) {
                return response()->json([
                    'message' => $e->errors()['file'][0] ?? 'Validation échouée.'
                ], 422);
            } catch (\Throwable $e) {
                Log::error('Erreur inattendue : ' . $e->getMessage());
                return response()->json([
                    'message' => 'Erreur serveur.',
                    'details' => $e->getMessage()
                ], 500);
            }
            $file = $request->file('file');
            $userFileName = $request->input('file_name');
            $originalExtension = strtolower($file->getClientOriginalExtension());

            if ($originalExtension !== 'ifc') {
                return response()->json(['error' => 'Seuls les fichiers .ifc sont autorisés.'], 422);
            }

            $tempPath = $this->storeTempFile($file, $userFileName, $originalExtension);

            // 1. Generate a unique filename
            $projet = Projet::find($projectId);
            $organisationId = $projet['organisation'] ?? null;
            $organisation = Organisation::find($organisationId);
            $organisationName = $organisation ? Str::slug($organisation['nom']) : 'unknown';

            $uploadId = $projet['upload_id'] ?? null;

            if (!$uploadId) {
                $uploadId = Str::uuid()->toString();
                Projet::update($projectId, ['upload_id' => $uploadId]);
            }

            $baseName = pathinfo($userFileName, PATHINFO_FILENAME);
            $extension = pathinfo($userFileName, PATHINFO_EXTENSION);
            $finalName = $baseName;
            $index = 1;
            while ($this->firebaseFileExists("uploads/{$organisationName}/{$uploadId}/{$finalName}/{$finalName}.ifc")) {
                $finalName = $baseName . '-' . $index;
                $index++;
            }
            $userFileName = $finalName;

            $firebaseFolder = "uploads/{$organisationName}/{$uploadId}/{$userFileName}/";

            // 2. Compress the IFC file
            $ifcPath = $tempPath;
            $compressedContent = $this->compressFile($ifcPath);

            // 3. Convert IFC → OBJ + XML using IfcConvert
            $conversionOutputDir = storage_path('app/converted/' . uniqid());
            if (!is_dir($conversionOutputDir)) {
                mkdir($conversionOutputDir, 0755, true);
            }

            $ifcConvertPath = env('IFC_CONVERT');
            $objPath = $conversionOutputDir . '/' . $userFileName . '.obj';
            $cmd = "\"$ifcConvertPath\" \"$ifcPath\" \"$objPath\" 2>&1";
            exec($cmd, $output, $returnCode);

            if ($returnCode === 0) {
                $zipPath = storage_path("app/zips/{$userFileName}_converted.zip");

                $zip = new \ZipArchive();
                if ($zip->open($zipPath, \ZipArchive::CREATE) === true) {
                    foreach (['.obj', '.mtl', '.xml'] as $ext) {
                        $fileToAdd = $conversionOutputDir . '/' . $userFileName . $ext;
                        if (file_exists($fileToAdd)) {
                            $zip->addFile($fileToAdd, basename($fileToAdd));
                        }
                    }
                    $zip->close();

                    // 4. Upload the ZIP to Firebase
                    $firebaseZipPath = $firebaseFolder . $userFileName . '.zip';
                    $this->uploadToFirebase(file_get_contents($zipPath), $firebaseZipPath);

                    // 5. Save the file information to the database
                    $this->saveToDatabase($firebaseZipPath, $userFileName, $projectId, $uploadId);
                } else {
                    Log::error("Impossible d’ouvrir le ZIP pour écriture");
                }
            } else {
                Log::error("Erreur conversion IFC → OBJ : " . implode("\n", $output));
                return response()->json([
                    'error' => 'Erreur de conversion IFC → OBJ',
                ], 500);
            }

            // 6. Upload the compressed IFC file to Firebase
            // $compressedFileName = $firebaseFolder . $userFileName . '.ifc';
            // $this->uploadToFirebase($compressedContent, $compressedFileName);

            // 7. Save the compressed file information to the database
            // $this->saveToDatabase($compressedFileName, $userFileName, $projectId, $uploadId);

            return response()->json([
                'message' => 'Fichier compressé et converti avec succès',
                'file_name' => $userFileName,
                'upload_id' => $uploadId
            ], 201);
        } catch (\Throwable $e) {
            Log::error("Erreur inattendue : " . $e->getMessage());
            return response()->json(['error' => 'Erreur inattendue', 'details' => $e->getMessage()], 500);
        }
    }

    /**
     * Validation de l'upload
     */
    private function validateUpload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:100000',
            'file_name' => 'required|string|max:255',
        ]);
    }

    /**
     * Vérifie si un fichier existe déjà sur Firebase Storage.
     *
     * @param string $path Chemin du fichier dans le bucket
     * @return bool True si le fichier existe
     */
    private function firebaseFileExists($path)
    {
        $storage = new StorageClient([
            'projectId' => config('firebase.project_id'),
            'keyFilePath' => config('firebase.credentials'),
        ]);
        $bucket = $storage->bucket(config('firebase.storage_bucket'));

        return $bucket->object($path)->exists();
    }

    /**
     * Enregistre le fichier temporairement sur le serveur.
     *
     * @param \Illuminate\Http\UploadedFile $file
     * @param string $userFileName Nom fourni par l'utilisateur
     * @param string $extension Extension du fichier (ex: .ifc)
     * @return string Chemin du fichier temporaire
     */
    private function storeTempFile($file, $userFileName, $extension)
    {
        $tempPath = storage_path('app/temp/' . $userFileName . '.' . $extension);
        $file->move(storage_path('app/temp/'), $userFileName . '.' . $extension);
        Log::info("Fichier temporaire enregistré : " . $tempPath);
        return $tempPath;
    }

    /**
     * Compresse un fichier en gzip.
     *
     * @param string $filePath Chemin du fichier source
     * @return string Contenu compressé
     * @throws \Exception si erreur de compression
     */
    private function compressFile($filePath)
    {
        Log::info("Compression du fichier...");
        $compressedContent = gzencode(file_get_contents($filePath), 5);
        if (!$compressedContent) {
            throw new \Exception("Erreur de compression.");
        }
        Log::info("Compression réussie.");
        return $compressedContent;
    }

    /**
     * Upload un fichier vers Firebase Storage.
     *
     * @param string $content Contenu du fichier
     * @param string $fileName Nom complet de destination dans le bucket
     * @return void
     * @throws \Exception si l’upload échoue
     */
    private function uploadToFirebase($content, $fileName)
    {
        try {
            $storage = new StorageClient([
                'projectId' => config('firebase.project_id'),
                'keyFilePath' => config('firebase.credentials'),
            ]);
            $bucket = $storage->bucket(config('firebase.storage_bucket'));

            $bucket->upload($content, [
                'name' => $fileName,
                'predefinedAcl' => 'publicRead',
                'metadata' => [
                    'contentType' => 'application/octet-stream',
                ],
            ]);
            Log::info("Upload réussi : " . $fileName);
        } catch (\Exception $e) {
            throw new \Exception("Erreur d'upload vers Firebase : " . $e->getMessage());
        }
    }

    /**
     * Enregistre les informations d’un fichier dans Firestore
     * et crée le lien avec l’utilisateur.
     *
     * @param string $fileName Nom du fichier stocké dans Firebase
     * @param string $userFileName Nom original de l'utilisateur
     * @param string $projectId ID du projet associé
     * @param string $uploadId ID de l’upload Firebase
     * @return void
     */
    private function saveToDatabase($fileName, $userFileName, $projectId, $uploadId)
    {
        try {
            $userId = session('user_id');

            $fileId = Fichier::create([
                'chemin_acces' => 'gs://bucket/fichiers/' . $fileName,
                'nom' => $userFileName,
                'projet' => $projectId,
                'upload_id' => $uploadId,
            ]);

            FichierUtilisateur::create([
                'fichier' => $fileId,
                'utilisateur' => $userId,
                'droit' => ['read', 'update', 'delete'],
                'date_creation' => now()->toDateTimeString()
            ]);
            Log::info("Enregistrement en base réussi.");
        } catch (\Exception $e) {
            throw new \Exception("Erreur lors de l'enregistrement en base : " . $e->getMessage());
        }
    }
}
