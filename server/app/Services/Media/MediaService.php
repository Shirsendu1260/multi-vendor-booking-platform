<?php

namespace App\Services\Media;

use App\Models\Media;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Alignment;
use Illuminate\Support\Facades\File;

class MediaService {
    private UploaderInterface $uploader;

    public function __construct() {
        $storageType = config('filesystems.media_storage_type'); // local/cloudinary

        if($storageType === 'local') {
            $this->uploader = new LocalUploader();
        }
        else if($storageType === 'cloudinary') {
            $this->uploader = new CloudinaryUploader();
        }
        else {
            throw new Exception("Unsupported storage type: " . strtoupper($storageType));
        }
    }

    public function upload(
        UploadedFile $file, 
        Model $owner, 
        string $mediaType, 
        string $uploadFolder, 
        string $thumbnailUploadFolder
    ): Media {
        $mediaStorageType = config('filesystems.media_storage_type'); // local/cloudinary

        // Stored in PHP's temporary upload directory, which is automatically cleaned up at the end of the request.
        $imagePath = $file->getRealPath();

        // Create new Intervention Image instance
        $manager = ImageManager::usingDriver(Driver::class);
        $thumbnailImage = $manager->decode($imagePath);

        // Cover a size of 225x225 and position crop on the left to create a thumbnail
        $thumbnailImage->cover(225, 225, Alignment::CENTER);

        // Generate a unique filename for the thumbnail
        $thumbnailFilename = uniqid('thumb_') . '.' . $file->getClientOriginalExtension();

        // Save the thumbnail image to temp folder
        $thumbnailImagePath = config('filesystems.temp_upload_path') . '/' . $thumbnailFilename;
        $thumbnailImage->save($thumbnailImagePath);

        // Upload the original file and thumbnail to the storage
        $originalFilePathAfterUpload = $this->uploader->upload($imagePath, $uploadFolder);
        $thumbnailFilePathAfterUpload = $this->uploader->upload($thumbnailImagePath, $thumbnailUploadFolder);

        // Save the media record in the database
        $media = Media::create([
            'fk_model_id' => $owner->id,
            'model_type' => get_class($owner),
            'type' => $mediaType,
            'cloudinary_original_file_public_id' => $mediaStorageType === 'cloudinary' 
                ? $originalFilePathAfterUpload['public_id'] 
                : null,
            'cloudinary_thumbnail_file_public_id' => $mediaStorageType === 'cloudinary' 
                ? $thumbnailFilePathAfterUpload['public_id'] 
                : null,
            'original_path' => $mediaStorageType === 'local' 
                ? $originalFilePathAfterUpload['path'] 
                : null,
            'thumbnail_path' => $mediaStorageType === 'local' 
                ? $thumbnailFilePathAfterUpload['path'] 
                : null,
        ]);

        // Delete the temporary thumbnail file after upload
        // No File::delete($imagePath) needed as PHP cleans up its own upload temp files automatically.
        File::delete($thumbnailImagePath);

        return $media;
    }

    public function uploadWithoutThumbnail(
        UploadedFile $file, 
        Model $owner, 
        string $mediaType, 
        string $uploadFolder
    ): Media {
        $mediaStorageType = config('filesystems.media_storage_type'); // local/cloudinary
        $imagePath = $file->getRealPath();

        // Upload the original file to the storage
        $originalFilePathAfterUpload = $this->uploader->upload($imagePath, $uploadFolder);

        // Save the media record in the database
        $media = Media::create([
            'fk_model_id' => $owner->id,
            'model_type' => get_class($owner),
            'type' => $mediaType,
            'cloudinary_original_file_public_id' => $mediaStorageType === 'cloudinary' 
                ? $originalFilePathAfterUpload['public_id'] 
                : null,
            'cloudinary_thumbnail_file_public_id' => null,
            'original_path' => $mediaStorageType === 'local' 
                ? $originalFilePathAfterUpload['path'] 
                : null,
            'thumbnail_path' => null,
        ]);

        return $media;
    }

    public function delete(Media $media): bool {
        $mediaInfo = [
            'file_path' => $media->original_path,
            'public_id' => $media->cloudinary_original_file_public_id
        ];

        // Delete the original file from the storage
        $originalFileDeleted = $this->uploader->delete($mediaInfo);

        // Delete the thumbnail file from the storage
        $mediaInfo['file_path'] = $media->thumbnail_path;
        $mediaInfo['public_id'] = $media->cloudinary_thumbnail_file_public_id;
        $thumbnailFileDeleted = $this->uploader->delete($mediaInfo);

        // Delete record from DB
        if($originalFileDeleted && $thumbnailFileDeleted) {
            return $media->delete();
        }

        // Deletion failed
        return false;
    }

    public function deleteWithoutThumbnail(Media $media): bool {
        $mediaInfo = [
            'file_path' => $media->original_path,
            'public_id' => $media->cloudinary_original_file_public_id
        ];

        // Delete the original file from the storage
        $originalFileDeleted = $this->uploader->delete($mediaInfo);

        // Delete record from DB
        if($originalFileDeleted) {
            return $media->delete();
        }

        // Deletion failed
        return false;
    }
}