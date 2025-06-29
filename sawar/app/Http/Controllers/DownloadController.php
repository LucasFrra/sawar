<?php

namespace App\Http\Controllers;

use App\Models\Fichier;
use Google\Cloud\Storage\StorageClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Class DownloadController
 *
 * Gère le téléchargement des fichiers stockés sur Firebase Storage.
 *
 * @package App\Http\Controllers
 */
class DownloadController extends Controller
{
    /**
     * Télécharge un fichier depuis Firebase Storage.
     *
     * @param  Request $request Requête contenant l'ID du fichier (`id`)
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     *         - Le fichier en téléchargement (octet-stream)
     *         - Ou un message d’erreur JSON si le fichier est introuvable ou en cas d'exception
     */
    public function download(Request $request)
    {
        $fileId = $request->id;

        try {
            $storage = new StorageClient([
                'projectId'   => config('firebase.project_id'),
                'keyFilePath' => config('firebase.credentials'),
            ]);
            $bucket = $storage->bucket(config('firebase.storage_bucket'));

            // Récupération du fichier en base Firestore
            $fichier = Fichier::find($fileId);

            if (empty($fichier)) {
                Log::error("Fichier introuvable : " . $fileId);
                return response()->json(['error' => 'Fichier non trouvé.'], 404);
            }

            $fileName = $fichier['nom'] . '.zip';
            $object   = $bucket->object('uploads' . '/' . Str::slug(session('user')['organisation']['nom']) . '/' . $fichier['upload_id'] . '/' . $fichier['nom'] . '/' . $fileName);

            if ($object->exists()) {
                $content  = $object->downloadAsString();
                $filename = basename($fileName);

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
