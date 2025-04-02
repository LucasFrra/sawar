<?php

namespace App\Http\Controllers;

use App\Models\Fichier;
use Illuminate\Http\Request;
use Google\Cloud\Storage\StorageClient;
use Illuminate\Support\Facades\Log;
use App\Jobs\ConvertAndUploadFile;

class FichierController extends BaseController
{
    protected string $model = Fichier::class;

    /**
     * Upload d'un fichier 3D vers Firebase Storage avec traitement asynchrone
     */
    public function upload(Request $request)
    {
        Log::info("Début de l'upload...");

        try {
            // Validation du fichier et du nom
            $request->validate([
                'file' => 'required|file|max:100000',
                'file_name' => 'required|string|max:255',
            ]);

            $file = $request->file('file');
            $userFileName = $request->input('file_name'); // Récupération du nom du fichier depuis le formulaire
            $originalExtension = strtolower($file->getClientOriginalExtension());
            Log::info("Fichier reçu : " . $file->getClientOriginalName());
            Log::info("Nom du fichier défini par l'utilisateur : " . $userFileName);

            $allowedExtensions = ['ifc', 'obj', 'stl', 'fbx', 'glb', 'gltf'];
            if (!in_array($originalExtension, $allowedExtensions)) {
                Log::error("Extension non autorisée : " . $originalExtension);
                return response()->json(['error' => 'Type de fichier non autorisé.'], 400);
            }

            // Stockage temporaire avec le nom défini par l'utilisateur
            $tempPath = storage_path('app/temp/' . $userFileName . '.' . $originalExtension);
            $file->move(storage_path('app/temp/'), $userFileName . '.' . $originalExtension);

            // Déléguer tout le traitement au job avec le nom personnalisé
            dispatch(new ConvertAndUploadFile($tempPath, $userFileName . '.' . $originalExtension));

            try {
                // Enregistrer dans la base Firestore
                Fichier::create([
                'chemin_acces' => 'gs://bucket/fichiers/' . $userFileName . '.ifc',
                'format' => strtoupper($originalExtension),
                'nom' => $userFileName,
                'projet' => '3cylvIr4dXez03GxH5kIP',
                ]);
                Log::info("Enregistrement en base réussi.");
            } catch (\Throwable $th) {
                Log::error("Erreur lors de l'enregistrement en base : " . $th->getMessage());
                return response()->json(['error' => 'Erreur lors de l\'enregistrement en base.'], 500);
            }

            return response()->json(['message' => 'Fichier uploadé avec succès, traitement en arrière-plan.', 'file_name' => $userFileName], 202);
        } catch (\Throwable $e) {
            Log::error("Erreur inattendue : " . $e->getMessage());
            return response()->json(['error' => 'Erreur inattendue', 'details' => $e->getMessage()], 500);
        }
    }

}
