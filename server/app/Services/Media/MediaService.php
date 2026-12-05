<?php

namespace App\Services\Media;

use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;

class MediaService {
    public function upload(UploadedFile $file, Model $owner, string $uploadFolder): Media {

    }

    public function uploadWithoutThumbnail(UploadedFile $file, Model $owner, string $uploadFolder): Media {

    }

    public function delete(Media $media): bool {

    }

    public function deleteWithoutThumbnail(Media $media): bool {

    }
}