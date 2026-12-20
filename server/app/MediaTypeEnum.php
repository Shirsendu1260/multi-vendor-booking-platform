<?php

namespace App;

enum MediaTypeEnum: string
{
    case ProfilePicture = 'profile_picture';
    case ServiceImage = 'service_image';
    case CoverPhoto = 'cover_photo';
    case GovernmentIdDocument = 'government_id_document';
}
