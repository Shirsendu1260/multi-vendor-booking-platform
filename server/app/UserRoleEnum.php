<?php

namespace App;

enum UserRoleEnum: string
{
    case CUSTOMER = 'customer';
    case VENDOR = 'vendor';
    case SUPER_ADMIN = 'super_admin';
    case VIEW_ONLY_ADMIN = 'view_only_admin';
}