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
        $originalImageCopy = $manager->decode($imagePath);
        $thumbnailImage = $manager->decode($imagePath);

        // Cover a size of 720x720 and position crop on the center to create the original image copy that will be stored
        $originalImageCopy->cover(720, 720, Alignment::CENTER);

        // Cover a size of 225x225 and position crop on the center to create a thumbnail
        $thumbnailImage->cover(225, 225, Alignment::CENTER);

        // Save the original image copy to temp folder
        $originalImagePath = config('filesystems.temp_upload_path') . '/' . uniqid('original_') . '.' . $file->getClientOriginalExtension();
        $originalImageCopy->save($originalImagePath);

        // Save the thumbnail image to temp folder
        $thumbnailImagePath = config('filesystems.temp_upload_path') . '/' . uniqid('thumb_') . '.' . $file->getClientOriginalExtension();
        $thumbnailImage->save($thumbnailImagePath);

        // Upload the original file and thumbnail to the storage
        $originalFilePathAfterUpload = $this->uploader->upload($originalImagePath, $uploadFolder);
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

        // Delete both temp files after upload
        File::delete([$originalImagePath, $thumbnailImagePath]);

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

        // Create new Intervention Image instance
        $manager = ImageManager::usingDriver(Driver::class);
        $originalImageCopy = $manager->decode($imagePath);

        // Cover a size of 720x720 and position crop on the center to create the original image copy that will be stored
        $originalImageCopy->cover(720, 720, Alignment::CENTER);

        // Save the original image copy to temp folder
        $originalImagePath = config('filesystems.temp_upload_path') . '/' . uniqid('original_') . '.' . $file->getClientOriginalExtension();
        $originalImageCopy->save($originalImagePath);

        // Upload the original file to the storage
        $originalFilePathAfterUpload = $this->uploader->upload($originalImagePath, $uploadFolder);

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

        File::delete($originalImagePath);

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