<?php
namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Google\Cloud\Storage\StorageClient;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class ConvertAndUploadFile implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $filePath;
    protected $fileName;

    public function __construct($filePath, $fileName)
    {
        $this->filePath = $filePath;
        $this->fileName = $fileName;
    }

    public function handle()
    {
        try {
            Log::info("Démarrage de la conversion et de l'upload pour : " . $this->fileName);

            $originalExtension = strtolower(pathinfo($this->fileName, PATHINFO_EXTENSION));
            $ifcPath = $this->filePath;

            // Si ce n'est pas déjà un fichier IFC, on le convertit
            if ($originalExtension !== 'ifc') {
                Log::info("Conversion en IFC nécessaire...");
                $ifcPath = str_replace(pathinfo($this->fileName, PATHINFO_EXTENSION), 'ifc', $this->filePath);
                $process = new Process(['python3', base_path('programs/convert_to_ifc.py'), $this->filePath, $ifcPath]);
                $process->run();

                if (!$process->isSuccessful()) {
                    throw new \Exception($process->getErrorOutput());
                }
                Log::info("Conversion en IFC réussie : " . $ifcPath);
            }

            // Compression avec gzencode() pour garantir la compatibilité Windows
            Log::info("Compression du fichier IFC...");
            $compressedContent = gzencode(file_get_contents($ifcPath), 5);
            if (!$compressedContent) {
                throw new \Exception("Erreur lors de la compression avec gzencode().");
            }
            Log::info("Compression réussie.");

            // Connexion à Firebase
            $storage = new StorageClient([
                'projectId' => config('firebase.project_id'),
                'keyFilePath' => config('firebase.credentials'),
            ]);
            $bucket = $storage->bucket(config('firebase.storage_bucket'));

            // Nom du fichier compressé sans changer l'extension
            $compressedFileName = 'uploads/' . pathinfo($this->fileName, PATHINFO_FILENAME) . '.ifc';

            // Upload avec le type MIME générique pour éviter les erreurs
            $bucket->upload($compressedContent, [
                'name' => $compressedFileName,
                'predefinedAcl' => 'publicRead',
                'metadata' => [
                    'contentType' => 'application/octet-stream',
                ],
            ]);

            Log::info("Upload du fichier IFC compressé réussi : " . $compressedFileName);
        } catch (\Exception $e) {
            Log::error("Erreur dans la tâche de conversion : " . $e->getMessage());
        }
    }
}
