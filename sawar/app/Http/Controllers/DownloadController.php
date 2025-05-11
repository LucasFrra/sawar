<?php

namespace App\Http\Controllers;

use App\Models\Fichier;
use Google\Cloud\Storage\StorageClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Response;

class DownloadController extends Controller
{
    /**
     * Télécharger un fichier depuis Firebase Storage
     */
    public function download(Request $request)
    {
        $fileId = $request->id;

        try {
            //Log::info("Tentative de téléchargement du fichier : " . $fileName);

            $storage = new StorageClient([
                'projectId' => config('firebase.project_id'),
                'keyFilePath' => config('firebase.credentials'),
            ]);
            $bucket = $storage->bucket(config('firebase.storage_bucket'));

            $fichier = Fichier::find($fileId);
            if(!$fichier) {
                Log::error("Fichier introuvable : " . $fileId);
                return response()->json(['error' => 'Fichier non trouvé.'], 404);
            }

            $fileName = $fichier['nom'] . '.' . 'ifc';
            $object = $bucket->object('uploads/' . $fileName);

            if ($object->exists()) {

                $content = $object->downloadAsString();
                $filename = basename($fileName);

                return response($content)
                    ->header('Content-Type', 'application/octet-stream')
                    ->header('Content-Disposition', 'attachment; filename="'.$filename.'"');


//                // Vérifier et créer le répertoire de téléchargement
//                $downloadPath = storage_path('app\downloads\\');
//
//
//                if (!is_dir($downloadPath)) {
//                    mkdir($downloadPath, 0777, true);
//                    Log::info("Répertoire de téléchargement créé : " . $downloadPath);
//                }
//
//                $content = $object->downloadAsString();
//                $localPath = $downloadPath . basename($fileName);
//
//                // Sauvegarder le fichier localement pour le téléchargement
//                file_put_contents($localPath, $content);
//                Log::info("Fichier téléchargé depuis Firebase : " . $fileName);
//
//                return response()->download($localPath)->deleteFileAfterSend(false);
            } else {
                Log::error("Fichier introuvable sur Firebase : " . $fileName);
                return response()->json(['error' => 'Fichier non trouvé.'], 404);
            }
        } catch (\Exception $e) {
            Log::error("Erreur lors du téléchargement depuis Firebase : " . $e->getMessage());
            return response()->json(['error' => 'Erreur lors du téléchargement.'], 500);
        }
    }
}
