<?php

namespace App\Http\Controllers;

use App\Models\Fichier;
use Google\Cloud\Storage\StorageClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DownloadController extends Controller
{
    /**
     * Télécharger un fichier depuis Firebase Storage
     */
    public function download(Request $request)
    {
        $fileId = $request->id;

        try {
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
                // Download the file content
                $content = $object->downloadAsString();
                $filename = basename($fileName);

                // Return a response that forces the browser to download the file
                return response($content)
                    ->header('Content-Type', 'application/octet-stream')
                    ->header('Content-Disposition', 'attachment; filename="'.$filename.'"')
                    ->header('Content-Length', strval(strlen($content)));
            } else {
                Log::error("Fichier introuvable sur Firebase : " . $fileName);
                return response()->json(['error' => 'Fichier non trouvé.'], 404);
            }
        } catch (\Exception $e) {
            Log::error("Erreur lors du téléchargement depuis Firebase : " . $e->getMessage());
            return response()->json(['error' => 'Erreur lors du téléchargement: ' . $e->getMessage()], 500);
        }
    }
}
