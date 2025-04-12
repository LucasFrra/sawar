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
     * Upload d'un fichier 3D vers Firebase Storage
     */
    public function upload(Request $request)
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
            $this->saveToDatabase($compressedFileName, $userFileName);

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
        $process = new Process(['python3', base_path('programs/convert_to_ifc.py'), $filePath, $ifcPath]);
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
    private function saveToDatabase($fileName, $userFileName)
    {
        try {
            // TODO: Changer le chemin d'acces en fonction du slug de l'entreprise
            // Et changer le projet avec le slug de l'entreprise
            Fichier::create([
                'chemin_acces' => 'gs://bucket/fichiers/' . $fileName,
                'nom' => $userFileName,
                'projet' => '3cylvIr4dXez03GxH5kIP',
            ]);
            Log::info("Enregistrement en base réussi.");
        } catch (\Exception $e) {
            throw new \Exception("Erreur lors de l'enregistrement en base : " . $e->getMessage());
        }
    }
}
