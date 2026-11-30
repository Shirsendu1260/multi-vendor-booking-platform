<?php

namespace App;

enum MediaStorageTypeEnum: string
{
    case Local = 'local';
    case Cloudinary = 'cloudinary';
}
