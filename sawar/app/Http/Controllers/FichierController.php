<?php

namespace App\Http\Controllers;

use App\Models\Fichier;
use Illuminate\Http\Request;
use Google\Cloud\Storage\StorageClient;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use ZipArchive;

class FichierController extends BaseController
{
    protected string $model = Fichier::class;

    /**
     * Upload d'un fichier 3D vers Firebase Storage après compression
     */
    public function upload(Request $request)
    {
        Log::info("Upload de fichier lancé...");

        try {
            // Capture toutes les erreurs
            set_error_handler(function ($severity, $message, $file, $line) {
                throw new \ErrorException($message, 0, $severity, $file, $line);
            });

            // Vérification de la réception du fichier
            if (!$request->hasFile('file')) {
                Log::error("Aucun fichier reçu !");
                return response()->json(['error' => 'Aucun fichier reçu.'], 400);
            }

            $file = $request->file('file');
            Log::info("Fichier détecté : " . $file->getClientOriginalName());

            // Vérification du type MIME
            $mimeType = $file->getMimeType();
            Log::info("Type MIME détecté : " . $mimeType);

            // Vérification de la taille du fichier
            $fileSize = $file->getSize();
            Log::info("Taille du fichier : " . $fileSize . " octets");

            // Vérification des droits d'accès sur le fichier
            if (!is_readable($file->getPathname())) {
                Log::error("Fichier non lisible : " . $file->getPathname());
                return response()->json(['error' => 'Fichier non lisible.'], 400);
            }

            // Compression du fichier
            $originalFileName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $originalExtension = $file->getClientOriginalExtension();
            $tempPath = storage_path('app/temp/' . $originalFileName . '.' . $originalExtension);
            $file->move(storage_path('app/temp/'), $originalFileName . '.' . $originalExtension);

            $zipPath = storage_path('app/temp/' . $originalFileName . '.zip');
            Log::info("Compression en cours : " . $zipPath);

            $zip = new \ZipArchive();
            if ($zip->open($zipPath, \ZipArchive::CREATE) === TRUE) {
                $zip->addFile($tempPath, $originalFileName . '.' . $originalExtension);
                $zip->close();
                Log::info("Compression réussie.");
            } else {
                Log::error("Erreur lors de la compression du fichier.");
                return response()->json(['error' => 'Erreur lors de la compression du fichier'], 500);
            }

            // Connexion à Firebase Storage
            try {
                $storage = new StorageClient([
                    'projectId' => config('firebase.project_id'),
                    'keyFilePath' => config('firebase.credentials'),
                ]);
                $bucketName = config('firebase.storage_bucket');
                Log::info("Bucket utilisé : " . $bucketName);

                $bucket = $storage->bucket($bucketName);
                Log::info("Connexion au bucket réussie.");
            } catch (\Exception $e) {
                Log::error("Erreur de connexion à Firebase Storage : " . $e->getMessage());
                return response()->json(['error' => 'Erreur de connexion à Firebase Storage'], 500);
            }

            // Upload du fichier compressé
            try {
                $fileName = 'uploads/' . Str::random(20) . '.zip';
                Log::info("Nom du fichier à envoyer : " . $fileName);

                $object = $bucket->upload(
                    file_get_contents($zipPath),
                    [
                        'name' => $fileName,
                        'predefinedAcl' => 'publicRead',
                    ]
                );

                Log::info("Upload réussi du fichier compressé.");
            } catch (\Exception $e) {
                Log::error("Erreur lors de l'upload vers Firebase : " . $e->getMessage());
                return response()->json(['error' => 'Erreur lors de l\'upload vers Firebase', 'details' => $e->getMessage()], 500);
            }

            return response()->json(['message' => 'Fichier compressé et uploadé avec succès !'], 201);
        } catch (\Throwable $e) {
            Log::error("Erreur capturée : " . $e->getMessage());
            return response()->json(['error' => 'Erreur inattendue', 'details' => $e->getMessage()], 500);
        } finally {
            restore_error_handler();
        }
    }

}
