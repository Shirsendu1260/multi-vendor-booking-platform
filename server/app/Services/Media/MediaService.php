<?php

namespace App\Services\Media;

use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Alignment;
use Illuminate\Support\Facades\File;

class MediaService {
    public function __construct(private CloudinaryUploader $cloudinaryUploader) {
    }

    public function upload(
        UploadedFile $profilePictureFile, 
        Model $owner, 
        string $mediaType, 
        string $uploadFolder, 
        string $thumbnailUploadFolder
    ): Media {
        // Stored in PHP's temporary upload directory, which is automatically cleaned up at the end of the request.
        $imagePath = $profilePictureFile->getRealPath();

        // Create new Intervention Image instance
        $manager = ImageManager::usingDriver(Driver::class);
        $originalImageCopy = $manager->decode($imagePath);
        $thumbnailImage = $manager->decode($imagePath);

        // Cover a size of 720x720 and position crop on the center to create the original image copy that will be stored
        $originalImageCopy->cover(720, 720, Alignment::CENTER);

        // Cover a size of 225x225 and position crop on the center to create a thumbnail
        $thumbnailImage->cover(225, 225, Alignment::CENTER);

        // Create the temp directory if not exists
        $tempDir = config('filesystems.temp_upload_path');
        if(!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        // Save the original image copy to temp folder
        $originalImagePath = $tempDir . '/' . uniqid('original_') . '.' . $profilePictureFile->getClientOriginalExtension();
        $originalImageCopy->save($originalImagePath);

        // Save the thumbnail image to temp folder
        $thumbnailImagePath = $tempDir . '/' . uniqid('thumb_') . '.' . $profilePictureFile->getClientOriginalExtension();
        $thumbnailImage->save($thumbnailImagePath);

        // Upload the original file and thumbnail to the storage
        $originalFilePathAfterUpload = $this->cloudinaryUploader->upload($originalImagePath, $uploadFolder);
        $thumbnailFilePathAfterUpload = $this->cloudinaryUploader->upload($thumbnailImagePath, $thumbnailUploadFolder);

        // Save the media record in the database
        $media = Media::create([
            'fk_model_id' => $owner->id,
            'model_type' => get_class($owner),
            'type' => $mediaType,
            'cloudinary_original_file_public_id' => $originalFilePathAfterUpload['public_id'],
            'cloudinary_thumbnail_file_public_id' => $thumbnailFilePathAfterUpload['public_id'],
            'cloudinary_original_secure_url' => $originalFilePathAfterUpload['secure_url'],
            'cloudinary_thumbnail_secure_url' => $thumbnailFilePathAfterUpload['secure_url'],
        ]);

        // Delete both temp files after upload
        File::delete([$originalImagePath, $thumbnailImagePath]);

        return $media;
    }

    public function uploadWithoutThumbnail(
        UploadedFile $profilePictureFile, 
        Model $owner, 
        string $mediaType, 
        string $uploadFolder
    ): Media {
        $imagePath = $profilePictureFile->getRealPath();

        // Create new Intervention Image instance
        $manager = ImageManager::usingDriver(Driver::class);
        $originalImageCopy = $manager->decode($imagePath);

        // Cover a size of 720x720 and position crop on the center to create the original image copy that will be stored
        $originalImageCopy->cover(720, 720, Alignment::CENTER);

        // Create the temp directory if not exists
        $tempDir = config('filesystems.temp_upload_path');
        if(!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        // Save the original image copy to temp folder
        $originalImagePath = $tempDir . '/' . uniqid('original_') . '.' . $profilePictureFile->getClientOriginalExtension();
        $originalImageCopy->save($originalImagePath);

        // Upload the original file to the storage
        $originalFilePathAfterUpload = $this->cloudinaryUploader->upload($originalImagePath, $uploadFolder);

        // Save the media record in the database
        $media = Media::create([
            'fk_model_id' => $owner->id,
            'model_type' => get_class($owner),
            'type' => $mediaType,
            'cloudinary_original_file_public_id' => $originalFilePathAfterUpload['public_id'],
            'cloudinary_thumbnail_file_public_id' => null,
            'cloudinary_original_secure_url' => $originalFilePathAfterUpload['secure_url'],
            'cloudinary_thumbnail_secure_url' => null,
        ]);

        File::delete($originalImagePath);

        return $media;
    }

    public function delete(Media $media): bool {
        $originalImagePublicId = $media->cloudinary_original_file_public_id;
        $thumbnailImagePublicId = $media->cloudinary_thumbnail_file_public_id;

        // Delete the original file and the thumbnail file from the storage
        $originalFileDeleted = $this->cloudinaryUploader->delete($originalImagePublicId);
        $thumbnailFileDeleted = $this->cloudinaryUploader->delete($thumbnailImagePublicId);

        // Delete record from DB
        if($originalFileDeleted && $thumbnailFileDeleted) {
            return $media->delete();
        }

        // Deletion failed
        return false;
    }

    public function deleteWithoutThumbnail(Media $media): bool {
        $originalImagePublicId = $media->cloudinary_original_file_public_id;

        // Delete the original file from the storage
        $originalFileDeleted = $this->cloudinaryUploader->delete($originalImagePublicId);

        // Delete record from DB
        if($originalFileDeleted) {
            return $media->delete();
        }

        // Deletion failed
        return false;
    }
}