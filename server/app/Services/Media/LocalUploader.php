<?php

namespace App\Services\Media;

use App\Services\Media\UploaderInterface;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class LocalUploader implements UploaderInterface {
    public function upload(string $localFilePath, string $uploadFolder): array {
        try {
            // 'php artisan storage:link' is already run, so the 'storage' directory is publicly 
            // accessible via the 'public/storage' URL.

            // basename() extracts only the filename from the full path
            $destinationPath = $uploadFolder . '/' . basename($localFilePath);

            // file_get_contents() is PHP’s built-in function for reading an entire file or URL into a single string
            // Storage::disk('local') always saves inside storage/app/
            Storage::disk('local')->put($destinationPath, file_get_contents($localFilePath));

            return [
                'path' => $destinationPath,
                'url' => asset('storage/' . $destinationPath),
            ];
        }
        catch (Exception $e) {
            $message = app()->environment('local') ? $e->getMessage() : 'UPLOAD FAILED ON LOCAL STORAGE.';
            Log::error('UPLOAD FAILED ERROR.', ['message' => $message]);
            return [];
        }
    }

    public function delete(array $mediaInfo): bool {
        $mediaFilePath = $mediaInfo['file_path'] ?? null;

        if(!$mediaFilePath) {
            Log::error('DELETE FAILED ERROR: No media file path provided.');
            return false;
        }

        try {
            // Delete the file
            if(Storage::disk('local')->exists($mediaFilePath)) {
                Storage::disk('local')->delete($mediaFilePath);
                Log::info('DELETE SUCCESSFUL: File deleted.', ['file_path' => $mediaFilePath]);
            } 
            else {
                Log::warning('DELETE WARNING: File not found.', ['file_path' => $mediaFilePath]);
            }

            return true;
        }
        catch (Exception $e) {
            $message = app()->environment('local') ? $e->getMessage() : 'DELETE FAILED ON LOCAL STORAGE.';
            Log::error('DELETE FAILED ERROR.', ['message' => $message]);
            return false;
        }
    }
}