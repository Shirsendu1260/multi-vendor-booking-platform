<?php

namespace App\Models;

use App\MediaStorageTypeEnum;
use App\MediaTypeEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'fk_model_id',
    'model_type',
    'type',
    'is_private',
    'cloudinary_original_file_public_id',
    'cloudinary_thumbnail_file_public_id',
    'cloudinary_original_secure_url',
    'cloudinary_thumbnail_secure_url',
])]
class Media extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'type' => MediaTypeEnum::class,
            'is_private' => 'boolean',
            'storage' => MediaStorageTypeEnum::class
        ];
    }


    // Relationships //

    public function model() {
        // name: internal label for this relationship (doesn't need to match any column)
        // type: real column holding the owning model's class name
        // id: real column holding the owning model's row id
        return $this->morphTo(name: 'model', type: 'model_type', id: 'fk_model_id');
    }
}
