<?php

namespace App\Services\Media;

use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Intervention\Image\Alignment;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use RuntimeException;
use Throwable;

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
        // We make resized copies in our own temp folder before sending them to Cloudinary.
        $imagePath = $profilePictureFile->getRealPath();
        $extension = $profilePictureFile->getClientOriginalExtension();

        // Create new Intervention Image instance
        $manager = ImageManager::usingDriver(Driver::class);
        $originalImageCopy = $manager->decode($imagePath);
        $thumbnailImage = $manager->decode($imagePath);

        // Cover a size of 720x720 and position crop on the center to create the original image copy that will be stored
        $originalImageCopy->cover(720, 720, Alignment::CENTER);

        // Cover a size of 225x225 and position crop on the center to create a thumbnail
        $thumbnailImage->cover(225, 225, Alignment::CENTER);

        $tempDir = $this->getTempDirectory();
        $originalImagePath = $tempDir.'/'.uniqid('original_').'.'.$extension;
        $thumbnailImagePath = $tempDir.'/'.uniqid('thumb_').'.'.$extension;

        // Track Cloudinary public ids separately as soon as each upload succeeds.
        // That lets the catch block delete whichever remote files were created if a
        // later step (thumbnail upload or database insert) fails.
        $originalPublicId = null;
        $thumbnailPublicId = null;

        try {
            // Save the original image copy to temp folder
            $originalImageCopy->save($originalImagePath);

            // Save the thumbnail image to temp folder
            $thumbnailImage->save($thumbnailImagePath);

            // Upload the original file and thumbnail to the storage
            $originalUpload = $this->cloudinaryUploader->upload($originalImagePath, $uploadFolder);
            $originalPublicId = $originalUpload['public_id'];

            $thumbnailUpload = $this->cloudinaryUploader->upload($thumbnailImagePath, $thumbnailUploadFolder);
            $thumbnailPublicId = $thumbnailUpload['public_id'];

            // Save the media record in the database
            return Media::create([
                'fk_model_id' => $owner->id,
                'model_type' => get_class($owner),
                'type' => $mediaType,
                'cloudinary_original_file_public_id' => $originalPublicId,
                'cloudinary_thumbnail_file_public_id' => $thumbnailPublicId,
                'cloudinary_original_secure_url' => $originalUpload['secure_url'],
                'cloudinary_thumbnail_secure_url' => $thumbnailUpload['secure_url'],
            ]);
        }
        catch(Throwable $e) {
            // cleanup of remote files after failure.
            if($originalPublicId !== null) {
                $this->cloudinaryUploader->delete($originalPublicId);
            }

            if($thumbnailPublicId !== null) {
                $this->cloudinaryUploader->delete($thumbnailPublicId);
            }

            throw $e;
        }
        finally {
            // Delete both temp files after upload
            File::delete([$originalImagePath, $thumbnailImagePath]);
        }
    }

    public function uploadWithoutThumbnail(
        UploadedFile $profilePictureFile,
        Model $owner,
        string $mediaType,
        string $uploadFolder
    ): Media {
        $imagePath = $profilePictureFile->getRealPath();
        $extension = $profilePictureFile->getClientOriginalExtension();

        // Create new Intervention Image instance
        $manager = ImageManager::usingDriver(Driver::class);
        $originalImageCopy = $manager->decode($imagePath);

        // Cover a size of 720x720 and position crop on the center to create the original image copy that will be stored
        $originalImageCopy->cover(720, 720, Alignment::CENTER);

        $tempDir = $this->getTempDirectory();
        $originalImagePath = $tempDir.'/'.uniqid('original_').'.'.$extension;
        $originalPublicId = null;

        try {
            // Save the original image copy to temp folder
            $originalImageCopy->save($originalImagePath);

            // Upload the original file to the storage
            $originalUpload = $this->cloudinaryUploader->upload($originalImagePath, $uploadFolder);
            $originalPublicId = $originalUpload['public_id'];

            // Save the media record in the database
            return Media::create([
                'fk_model_id' => $owner->id,
                'model_type' => get_class($owner),
                'type' => $mediaType,
                'cloudinary_original_file_public_id' => $originalPublicId,
                'cloudinary_thumbnail_file_public_id' => null,
                'cloudinary_original_secure_url' => $originalUpload['secure_url'],
                'cloudinary_thumbnail_secure_url' => null,
            ]);
        }
        catch(Throwable $e) {
            if($originalPublicId !== null) {
                $this->cloudinaryUploader->delete($originalPublicId);
            }

            throw $e;
        }
        finally {
            File::delete($originalImagePath);
        }
    }

    public function uploadPrivateDocument(
        UploadedFile $privateDocumentFile,
        Model $owner,
        string $mediaType,
        string $uploadFolder
    ): Media {
        // PHP stores the uploaded file in a temporary directory and automatically deletes it once the request finishes.
        $filePath = $privateDocumentFile->getRealPath();
        $originalPublicId = null;

        try {
            // Upload the original file to the storage
            $originalUpload = $this->cloudinaryUploader->uploadPrivatePdf($filePath, $uploadFolder);
            $originalPublicId = $originalUpload['public_id'];

            // Save the media record in the database
            return Media::create([
                'fk_model_id' => $owner->id,
                'model_type' => get_class($owner),
                'type' => $mediaType,
                'cloudinary_original_file_public_id' => $originalPublicId,
                'is_private' => true, // non-public resource
            ]);
        } catch (Throwable $e) {
            // cleanup of remote file after failure
            if ($originalPublicId !== null) {
                $this->cloudinaryUploader->delete($originalPublicId, true); // true = denotes non-public resource
            }

            throw $e;
        }
    }

    public function delete(Media $media): bool {
        $originalPublicId = $media->cloudinary_original_file_public_id;
        $thumbnailPublicId = $media->cloudinary_thumbnail_file_public_id;

        // Some media (for example, a document with no thumbnail) only has an
        // original file. Treat a missing file as already deleted instead of
        // calling Cloudinary with a null id and failing the whole delete.
        // Delete the original file from the storage
        $originalFileDeleted = true;
        if($originalPublicId !== null) {
            $originalFileDeleted = $this->cloudinaryUploader->delete($originalPublicId, $media->is_private);
        }

        // If it is not a private file, then it might be an image and can have a thumbnail too
        $thumbnailFileDeleted = true;
        if(!$media->is_private) {
            if($thumbnailPublicId !== null) {
                $thumbnailFileDeleted = $this->cloudinaryUploader->delete($thumbnailPublicId);
            }
        }

        // Delete record from DB
        // Delete the database record only after the remote files are gone.
        if($originalFileDeleted && $thumbnailFileDeleted) {
            return $media->delete();
        }

        // Deletion failed
        return false;
    }

    public function signedPrivateDownloadUrl(Media $media, string $fileFormat): string {
        if(!$media->is_private) {
            throw new RuntimeException(__('media.not_private_media'));
        }

        if(!$media->cloudinary_original_file_public_id) {
            throw new RuntimeException(__('media.missing_original_file'));
        }

        $url = $this->cloudinaryUploader->privateDownloadUrl($media->cloudinary_original_file_public_id, $fileFormat);
        return $url;
    }

    private function getTempDirectory(): string {
        $tempDir = config('filesystems.temp_upload_path');

        // Create the temp directory if not exists
        if(!is_dir($tempDir)) {
            // The @ hides a warning if another request creates the folder at the same moment
            @mkdir($tempDir, 0755, true);
        }

        // If the folder still does not exist, we cannot save temp files.
        if(!is_dir($tempDir)) {
            throw new RuntimeException(__('media.upload_failed'));
        }

        return $tempDir;
    }
}