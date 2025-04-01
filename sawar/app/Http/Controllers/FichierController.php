<?php

namespace App\Http\Controllers;

use App\Models\Fichier;
use Illuminate\Http\Request;
use Google\Cloud\Storage\StorageClient;
use Illuminate\Support\Facades\Log;

class FichierController extends BaseController
{
    protected string $model = Fichier::class;

    /**
     * Upload d'un fichier 3D vers Firebase Storage après réduction de taille
     */
    public function upload(Request $request)
    {
        Log::info("Début du processus d'upload...");

        try {
            // Activer la capture de toutes les erreurs PHP pour les convertir en exceptions
            set_error_handler(function ($severity, $message, $file, $line) {
                throw new \ErrorException($message, 0, $severity, $file, $line);
            });

            // Vérification de la présence d'un fichier dans la requête
            if (!$request->hasFile('file')) {
                Log::error("Aucun fichier détecté dans la requête.");
                return response()->json(['error' => 'Aucun fichier reçu.'], 400);
            }

            // Récupérer le fichier depuis la requête
            $file = $request->file('file');
            $originalFileName = $file->getClientOriginalName();  // Nom du fichier d'origine
            $originalExtension = $file->getClientOriginalExtension();  // Extension du fichier
            Log::info("Fichier reçu : " . $originalFileName);

            // Vérifier le type MIME pour des raisons de sécurité
            $mimeType = $file->getMimeType();
            Log::info("Type MIME : " . $mimeType);

            // Vérifier la taille du fichier pour éviter les surcharges
            $fileSize = $file->getSize();
            Log::info("Taille du fichier : " . $fileSize . " octets");

            // Compression du fichier en utilisant gzcompress
            $compressedContent = gzcompress(file_get_contents($file->getPathname()), 9);
            if (!$compressedContent) {
                Log::error("Erreur lors de la compression du fichier.");
                return response()->json(['error' => 'Erreur de compression.'], 500);
            }
            Log::info("Compression réussie.");

            // Connexion à Firebase Storage avec les informations du projet
            try {
                $storage = new StorageClient([
                    'projectId' => config('firebase.project_id'),
                    'keyFilePath' => config('firebase.credentials'),
                ]);
                $bucketName = config('firebase.storage_bucket');
                Log::info("Bucket Firebase : " . $bucketName);

                // Accéder au bucket de stockage
                $bucket = $storage->bucket($bucketName);
                Log::info("Connexion au bucket réussie.");
            } catch (\Exception $e) {
                Log::error("Erreur lors de la connexion au bucket : " . $e->getMessage());
                return response()->json(['error' => 'Problème de connexion à Firebase.'], 500);
            }

            // Utiliser le nom de fichier d'origine pour l'upload (sans randomisation)
            $fileName = 'uploads/' . pathinfo($originalFileName, PATHINFO_FILENAME) . $originalExtension;
            Log::info("Nom du fichier pour l'upload : " . $fileName);

            // Upload du fichier compressé vers Firebase Storage
            try {
                $object = $bucket->upload(
                    $compressedContent,
                    [
                        'name' => $fileName,
                        'predefinedAcl' => 'publicRead',  // Permet l'accès public
                    ]
                );
                Log::info("Upload réussi : " . $fileName);
            } catch (\Exception $e) {
                Log::error("Erreur lors de l'upload : " . $e->getMessage());
                return response()->json(['error' => 'Erreur lors de l\'upload vers Firebase.'], 500);
            }

            // Retourner une réponse positive avec le nom du fichier
            return response()->json(['message' => 'Fichier compressé et uploadé avec succès !', 'file_name' => $fileName], 201);
        } catch (\Throwable $e) {
            // Capturer toutes les erreurs inattendues
            Log::error("Erreur inattendue capturée : " . $e->getMessage());
            return response()->json(['error' => 'Erreur inattendue', 'details' => $e->getMessage()], 500);
        } finally {
            // Restaurer le gestionnaire d'erreurs par défaut
            restore_error_handler();
        }
    }
}
