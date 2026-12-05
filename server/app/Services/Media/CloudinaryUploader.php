<?php

namespace App\Services\Media;

use App\Services\Media\UploaderInterface;
use Cloudinary\Api\Upload\UploadApi;
use Exception;
use Illuminate\Support\Facades\Log;

class CloudinaryUploader implements UploaderInterface {
    private array $cloudinaryConfig;
    private UploadApi $uploadApi;

    public function __construct() {
        // When the object of this class is created, the constructor will be called automatically
        // to initialize the object with the Cloudinary configuration and UploadApi instance.

        $this->cloudinaryConfig = [
            'cloud' => [
                'cloud_name' => config('services.cloudinary.cloud_name'),
                'api_key' => config('services.cloudinary.api_key'),
                'api_secret' => config('services.cloudinary.api_secret')
            ],
            'url' => [
                'secure' => true // Return 'https' URLs
            ]
        ];

        $this->uploadApi = new UploadApi($this->cloudinaryConfig);
    }

    public function upload(string $localFilePath, string $uploadFolder): array {
        $cloudinaryUploadOptions = [
            'unique_filename' => true, // Generate a unique filename for the uploaded file
            'overwrite' => true, // Overwrite if same filename already exists
            'resource_type' => 'image',
            'allowed_formats' => ['jpg', 'png', 'jpeg'],
            'folder' => $uploadFolder
        ];

        try {
            $uploadResult = $this->uploadApi->upload($localFilePath, $cloudinaryUploadOptions);
            $uploadResult = json_decode(json_encode($uploadResult), true); // Convert to associative array
            Log::info('UPLOAD SUCCESSFUL ON CLOUDINARY.', ['result' => $uploadResult]);
            return $uploadResult;
        }
        catch (Exception $e) {
            $message = app()->environment('local') ? $e->getMessage() : 'UPLOAD FAILED ON CLOUDINARY.';
            Log::error('UPLOAD FAILED ERROR.', ['message' => $message]);
            return [];
        }
    }

    public function delete(array $mediaInfo): bool {
        $cloudinaryPublicId = $mediaInfo['public_id'] ?? null;

        if(!$cloudinaryPublicId) {
            Log::error('DELETE FAILED ERROR: No Cloudinary public_id provided.');
            return false;
        }

        try {
            $deleteResult = $this->uploadApi->destroy($cloudinaryPublicId);
            $deleteResult = json_decode(json_encode($deleteResult), true); // Convert to associative array
            Log::info('DELETE SUCCESSFUL ON CLOUDINARY.', [
                'public_id' => $cloudinaryPublicId, 
                'result' => $deleteResult
            ]);
            return true;
        }
        catch (Exception $e) {
            $message = app()->environment('local') ? $e->getMessage() : 'DELETE FAILED ON CLOUDINARY.';
            Log::error('DELETE FAILED ERROR.', ['message' => $message]);
            return false;
        }
    }
}