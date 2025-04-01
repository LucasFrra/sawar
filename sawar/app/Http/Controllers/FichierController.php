<?php

namespace App\Http\Controllers;

use App\Models\Fichier;
use Illuminate\Http\Request;
use Google\Cloud\Storage\StorageClient;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class FichierController extends BaseController
{
    protected string $model = Fichier::class;

    /**
     * Upload d'un fichier 3D vers Firebase Storage après réduction de taille et conversion en IFC si nécessaire
     */
    public function upload(Request $request)
    {
        Log::info("Début du processus d'upload...");

        try {
            // Activer la capture de toutes les erreurs PHP pour les convertir en exceptions
            set_error_handler(function ($severity, $message, $file, $line) {
                throw new \ErrorException($message, 0, $severity, $file, $line);
            });

            // Validation des fichiers - Accepter tout fichier pour la vérification manuelle
            $request->validate([
                'file' => 'required|file|max:100000',
            ]);

            // Vérification de la présence d'un fichier dans la requête
            if (!$request->hasFile('file')) {
                Log::error("Aucun fichier détecté dans la requête.");
                return response()->json(['error' => 'Aucun fichier reçu.'], 400);
            }

            // Récupérer le fichier depuis la requête
            $file = $request->file('file');
            $originalFileName = $file->getClientOriginalName();
            $originalExtension = strtolower($file->getClientOriginalExtension());
            Log::info("Fichier reçu : " . $originalFileName);

            // Vérification manuelle de l'extension
            $allowedExtensions = ['ifc', 'obj', 'stl', 'fbx', 'glb', 'gltf'];
            if (!in_array($originalExtension, $allowedExtensions)) {
                Log::error("Extension non autorisée : " . $originalExtension);
                return response()->json(['error' => 'Le fichier doit être de type: ifc, obj, stl, fbx, glb, gltf.'], 400);
            }

            // Vérification de la taille du fichier
            $fileSize = $file->getSize();
            Log::info("Taille du fichier : " . $fileSize . " octets");

            // Chemin temporaire pour le fichier d'origine
            $tempPath = storage_path('app/temp/' . $originalFileName);
            $file->move(storage_path('app/temp/'), $originalFileName);
            Log::info("Fichier sauvegardé temporairement : " . $tempPath);

            // Vérifier si le fichier doit être converti en .ifc
            if ($originalExtension !== 'ifc') {
                Log::info("Le fichier n'est pas au format IFC, conversion en cours...");
                $ifcFileName = pathinfo($originalFileName, PATHINFO_FILENAME) . '.ifc';
                $ifcPath = storage_path('app/temp/' . $ifcFileName);

                try {
                    // Vérifier l'existence du script
                    $scriptPath = base_path('programs/convert_to_ifc.py');
                    if (!file_exists($scriptPath)) {
                        Log::error("Le script de conversion n'existe pas : " . $scriptPath);
                        return response()->json(['error' => 'Script de conversion introuvable.'], 500);
                    }

                    // Exécuter la conversion via le script Python
                    Log::info("Lancement de la commande Python pour la conversion...");
                    $process = new Process(['python', $scriptPath, $tempPath, $ifcPath]);
                    $process->run();

                    // Récupération des sorties du script
                    $output = $process->getOutput();
                    $errorOutput = $process->getErrorOutput();

                    // Filtrer les caractères non UTF-8
                    $output = mb_convert_encoding($output, 'UTF-8', 'UTF-8');
                    $errorOutput = mb_convert_encoding($errorOutput, 'UTF-8', 'UTF-8');

                    Log::info("Sortie du script : " . $output);
                    if (!empty($errorOutput)) {
                        Log::error("Erreur du script Python : " . $errorOutput);
                    }

                    // Vérifier si la conversion a réussi
                    if (!$process->isSuccessful()) {
                        throw new ProcessFailedException($process);
                    }

                    // Vérifier si le fichier IFC existe après conversion
                    if (!file_exists($ifcPath) || filesize($ifcPath) < 100) {
                        Log::error("Fichier IFC généré invalide ou vide.");
                        return response()->json(['error' => 'La conversion en IFC a échoué ou le fichier est vide.'], 500);
                    }

                    Log::info("Conversion en IFC réussie. Fichier enregistré à : " . $ifcPath);
                    $tempPath = $ifcPath;
                    $originalExtension = 'ifc';

                } catch (\Exception $e) {
                    $errorMessage = mb_convert_encoding($e->getMessage(), 'UTF-8', 'UTF-8');
                    Log::error("Erreur lors de la conversion en IFC : " . $errorMessage);
                    return response()->json(['error' => 'Erreur de conversion.', 'details' => $errorMessage], 500);
                }
            }


            // Compression du fichier
            $compressedContent = gzcompress(file_get_contents($tempPath), 9);
            if (!$compressedContent) {
                Log::error("Erreur lors de la compression du fichier.");
                return response()->json(['error' => 'Erreur de compression.'], 500);
            }
            Log::info("Compression réussie.");

            // Connexion à Firebase Storage
            try {
                $storage = new StorageClient([
                    'projectId' => config('firebase.project_id'),
                    'keyFilePath' => config('firebase.credentials'),
                ]);
                $bucketName = config('firebase.storage_bucket');
                Log::info("Bucket Firebase : " . $bucketName);

                $bucket = $storage->bucket($bucketName);
                Log::info("Connexion au bucket réussie.");
            } catch (\Exception $e) {
                Log::error("Erreur lors de la connexion au bucket : " . $e->getMessage());
                return response()->json(['error' => 'Problème de connexion à Firebase.'], 500);
            }

            // Nom de fichier pour l'upload
            $fileName = 'uploads/' . pathinfo($originalFileName, PATHINFO_FILENAME) . '.' . $originalExtension;
            Log::info("Nom du fichier pour l'upload : " . $fileName);

            // Upload vers Firebase Storage
            try {
                $object = $bucket->upload(
                    $compressedContent,
                    [
                        'name' => $fileName,
                        'predefinedAcl' => 'publicRead',
                    ]
                );
                Log::info("Upload réussi : " . $fileName);
            } catch (\Exception $e) {
                Log::error("Erreur lors de l'upload : " . $e->getMessage());
                return response()->json(['error' => 'Erreur lors de l\'upload vers Firebase.'], 500);
            }

            return response()->json(['message' => 'Fichier compressé et uploadé avec succès !', 'file_name' => $fileName], 201);
        } catch (\Throwable $e) {
            Log::error("Erreur inattendue capturée : " . $e->getMessage());
            return response()->json(['error' => 'Erreur inattendue', 'details' => $e->getMessage()], 500);
        } finally {
            restore_error_handler();
        }
    }
}
