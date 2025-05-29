<?php

namespace App\Http\Controllers;

use App\Models\Fichier;
use App\Models\fichierUtilisateur;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Google\Cloud\Storage\StorageClient;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class FichierController extends BaseController
{
    protected string $model = Fichier::class;

    /**
     * Liste les fichiers d’un projet accessibles à l’utilisateur avec leur date de création
     *
     * @param string $projectId ID du projet
     * @return \Illuminate\Http\JsonResponse
     */
    public function listFiles($projectId) 
    {
        $user = session('user');

        // Récupère les fichiers liés au projet
        $fichiers = Fichier::where("projet", "==", $projectId)->getResults();

        // Récupère les droits de l'utilisateur
        $droits = fichierUtilisateur::where("utilisateur", "==", $user["id"])->getResults();

        // Indexe les droits par ID de fichier
        $droitsParFichier = [];
        foreach ($droits as $droit) {
            $droitsParFichier[$droit['fichier']] = [
                'droit' => $droit['droit'],
                'date_creation' => $droit['date_creation']
            ];
        }

        // Filtre les fichiers accessibles (lecture = 4)
        $fichiersAccessibles = array_filter($fichiers, function($fichier) use ($droitsParFichier) {
            return isset($droitsParFichier[$fichier['id']]) && ($droitsParFichier[$fichier['id']]['droit'] & 4) === 4;
        });

        // Ajoute la date de création à chaque fichier
        foreach ($fichiersAccessibles as &$fichier) {
            $fichier['date_creation'] = $droitsParFichier[$fichier['id']]['date_creation'] ?? null;
            $fichier['droit'] = $droitsParFichier[$fichier['id']]['droit'] ?? null;
        }

        return response()->json(array_values($fichiersAccessibles));
    }

    public function show($id)
    {
        $user = session('user');

        $droit = fichierUtilisateur::where("utilisateur", "==", $user["id"])
            ->where("fichier", "==", $id)
            ->first();

        // vérifier que l'utilisateur le droit de lire (droit de lecture = 4)
        $canReadFile = isset($droit) && ($droit['droit'] & 4) === 4;

        if(!$canReadFile) {
            return response()->json(['error' => 'Unauthorized'], 403);
        } else {
            $fichier = Fichier::find($id);

            if ($fichier) {
                return response()->json($fichier);
            } else {
                return response()->json(['error' => 'File not found'], 404);
            }
        }
    }

    public function destroy($id)
    {
        $user = session('user');

        $droit = fichierUtilisateur::where("utilisateur", "==", $user["id"])
            ->where("fichier", "==", $id)
            ->first();

        // vérifier que l'utilisateur le droit de lire (droit de suppression = 8)
        $canDeleteFile = isset($droit) && ($droit['droit'] & 8) === 8;

        if(!$canDeleteFile) {
            return response()->json(['error' => 'Unauthorized'], 403);
        } else {
            $fichier = Fichier::find($id);

            if ($fichier) {
                Fichier::delete($id);
                return response()->json(['message' => 'File deleted successfully']);
            } else {
                return response()->json(['error' => 'File not found'], 404);
            }
        }
    }

    public function update(Request $request, $id) {

        $user = session('user');

        $droit = fichierUtilisateur::where("utilisateur", "==", $user["id"])
            ->where("fichier", "==", $id)
            ->first();

        // vérifier que l'utilisateur le droit de lire (droit de modif = 1)
        $canUpdateFile = isset($droit) && ($droit['droit'] & 1) === 1;

        if(!$canUpdateFile) {
            return response()->json(['error' => 'Unauthorized'], 403);
        } else {
            $fichier = Fichier::find($id);

            if ($fichier) {
                parent::update($request, $id);
                return response()->json(['message' => 'File updated successfully']);
            } else {
                return response()->json(['error' => 'File not found'], 404);
            }
        }
    }

    /**
     * Upload d'un fichier 3D vers Firebase Storage
     */
    public function upload(Request $request, $projectId)
    {
        Log::info("Début de l'upload...");

        try {
            $this->validateUpload($request);
            $file = $request->file('file');
            $userFileName = $request->input('file_name');
            $originalExtension = strtolower($file->getClientOriginalExtension());
            $tempPath = $this->storeTempFile($file, $userFileName, $originalExtension);

            // Vérification du format et traitement
            if ($originalExtension !== 'ifc') {
                $ifcPath = $this->convertToIfc($tempPath, $userFileName);
            } else {
                $ifcPath = $tempPath;
            }

            // Compression du fichier IFC
            $compressedContent = $this->compressFile($ifcPath);

            // Upload du fichier vers Firebase
            $compressedFileName = 'uploads/' . $userFileName . '.ifc';
            $this->uploadToFirebase($compressedContent, $compressedFileName);

            // Enregistrement en base
            $this->saveToDatabase($compressedFileName, $userFileName, $projectId);

            return response()->json(['message' => 'Fichier compressé et uploadé avec succès !', 'file_name' => $compressedFileName], 201);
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
     * Enregistrement temporaire du fichier
     */
    private function storeTempFile($file, $userFileName, $extension)
    {
        $tempPath = storage_path('app/temp/' . $userFileName . '.' . $extension);
        $file->move(storage_path('app/temp/'), $userFileName . '.' . $extension);
        Log::info("Fichier temporaire enregistré : " . $tempPath);
        return $tempPath;
    }

    /**
     * Conversion en fichier IFC
     */
    private function convertToIfc($filePath, $userFileName)
    {
        Log::info("Conversion en IFC...");
        $ifcPath = str_replace(pathinfo($filePath, PATHINFO_EXTENSION), 'ifc', $filePath);
        $process = new Process(['python', base_path('programs/convert_to_ifc.py'), $filePath, $ifcPath]);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new \Exception("Erreur de conversion : " . $process->getErrorOutput());
        }

        Log::info("Conversion en IFC réussie : " . $ifcPath);
        return $ifcPath;
    }

    /**
     * Compression du fichier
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
     * Upload du fichier vers Firebase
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
     * Enregistrement en base de données
     */
    private function saveToDatabase($fileName, $userFileName, $projectId)
    {
        try {
            $userId = session('user_id');

            $fileId = Fichier::create([
                'chemin_acces' => 'gs://bucket/fichiers/' . $fileName,
                'nom' => $userFileName,
                'projet' => $projectId
            ]);

            FichierUtilisateur::create([
                'fichier' => $fileId,
                'utilisateur' => $userId,
                'droit' => 4,
                'date_creation' => now()->toDateTimeString()
            ]);
            Log::info("Enregistrement en base réussi.");
        } catch (\Exception $e) {
            throw new \Exception("Erreur lors de l'enregistrement en base : " . $e->getMessage());
        }
    }
}
