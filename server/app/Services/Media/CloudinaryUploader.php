<?php

namespace App\Services\Media;

use Cloudinary\Api\Upload\UploadApi;
use Exception;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class CloudinaryUploader {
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

    private function uploadHelper(string $localFilePath, array $cloudinaryUploadOptions): array {
        try {
            $uploadResult = $this->uploadApi->upload($localFilePath, $cloudinaryUploadOptions);
            $uploadResult = json_decode(json_encode($uploadResult), true); // Convert to associative array
            // Log only the public id, not the whole API response. The full response
            // contains URLs and metadata that we do not need in our log files.
            $publicId = null;
            if(isset($uploadResult['public_id'])) {
                $publicId = $uploadResult['public_id'];
            }
            Log::info('UPLOAD SUCCESSFUL ON CLOUDINARY.', ['public_id' => $publicId]);

            return $uploadResult;
        } 
        catch(Exception $e) {
            // The error is useful for debugging, but the caller must not receive an
            // empty array and then try to read ['public_id'] from it. Throw instead,
            // so MediaService knows the upload failed and can clean up.
            Log::error('UPLOAD FAILED ON CLOUDINARY.', [
                'message' => $e->getMessage(),
            ]);

            throw new RuntimeException(__('media.upload_failed'), 0, $e);
        }
    }

    public function upload(string $localFilePath, string $uploadFolder): array {
        $cloudinaryUploadOptions = [
            'unique_filename' => true, // Generate a unique filename for the uploaded file
            'overwrite' => true, // Overwrite if same filename already exists
            'resource_type' => 'image',
            'allowed_formats' => ['jpg', 'png', 'jpeg'],
            'folder' => $uploadFolder,
        ];

        return $this->uploadHelper($localFilePath, $cloudinaryUploadOptions);
    }

    public function uploadPrivatePdf(string $localFilePath, string $uploadFolder): array {
        $cloudinaryUploadOptions = [
            // If a file is uploaded as 'authenticated', this URL does not work:
            // https://res.cloudinary.com/<cloud>/image/authenticated/<public_id>.pdf
            // Cloudinary returns 401 Unauthorized. To access it, the URL must contain a valid signature.
            // Our server uses the Cloudinary API secret to create a signature
            'type' => 'authenticated',

            'unique_filename' => true, // Generate a unique filename for the uploaded file
            'overwrite' => true, // Overwrite if same filename already exists
            'resource_type' => 'image',
            'allowed_formats' => ['pdf'],
            'folder' => $uploadFolder,
        ];

        return $this->uploadHelper($localFilePath, $cloudinaryUploadOptions);
    }

    public function privateDownloadUrl(string $publicId, string $fileFormat): string {
        $downloadOptions = [
            'type' => 'authenticated',
            'resource_type' => 'image',
            'expires_at' => time() + config('vendor_profile.government_id_url_ttl_seconds'),
        ];

        try {
            // It returns a URL like:
            // https://api.cloudinary.com/v1_1/<cloud>/image/download?public_id=...&format=...&expires_at=...&signature=...
            $url = $this->uploadApi->privateDownloadUrl($publicId, $fileFormat, $downloadOptions);

            return $url;
        }
        catch(Exception $e) {
            $message = app()->environment('local')
                ? $e->getMessage()
                : 'FAILED TO GENERATE PRIVATE DOWNLOAD URL ON CLOUDINARY.';
            Log::error('FAILED TO GENERATE PRIVATE DOWNLOAD URL ON CLOUDINARY.', ['message' => $message]);
            throw new RuntimeException(__('media.private_download_url_failed'), 0, $e);
        }
    }

    public function delete(string $publicId, bool $isPrivate = false): bool {
        if (!$publicId) {
            Log::error('DELETE FAILED ERROR: No Cloudinary public_id provided.');
            return false;
        }

        try {
            $deleteResult = null;
            if($isPrivate) {
                $deleteResult = $this->uploadApi->destroy($publicId, [
                    'type' => 'authenticated',
                    'resource_type' => 'image',
                ]);
            }
            else {
                $deleteResult = $this->uploadApi->destroy($publicId);
            }

            $deleteResult = json_decode(json_encode($deleteResult), true); // Convert to associative array
            Log::info('DELETE SUCCESSFUL ON CLOUDINARY.', [
                'public_id' => $publicId,
                'result' => $deleteResult
            ]);

            return true;
        }
        catch(Exception $e) {
            $message = app()->environment('local') ? $e->getMessage() : 'DELETE FAILED ON CLOUDINARY.';
            Log::error('DELETE FAILED ERROR.', ['message' => $message]);
            return false;
        }
    }
}