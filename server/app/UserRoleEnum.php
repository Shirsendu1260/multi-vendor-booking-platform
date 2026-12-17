<?php

namespace App;

enum UserRoleEnum: string
{
    case CUSTOMER = 'customer';
    case VENDOR = 'vendor';
    case SUPER_ADMIN = 'super_admin';
    case STAFF_ADMIN = 'staff_admin';
}