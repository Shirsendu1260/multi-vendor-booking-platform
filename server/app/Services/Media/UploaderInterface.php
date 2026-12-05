<?php

namespace App\Services\Media;

// CloudinaryUploader and LocalUploader implement this interface for upload() and delete() signatures
interface UploaderInterface {
    public function upload(string $localFilePath, string $uploadFolder): array;

    // For local uploads, $mediaInfo will contain the actual filepath (original/thumbnail) but no Cloudinary public_id
    // For Cloudinary uploads, $mediaInfo will contain only the public_id from Cloudinary
    // $mediaInfo = [
    //     'file_path' => 'filepath-of-original-or-thumbnail-file',
    //     'public_id' => 'cloudinary-public-id'
    // ]
    public function delete(array $mediaInfo): bool;
}