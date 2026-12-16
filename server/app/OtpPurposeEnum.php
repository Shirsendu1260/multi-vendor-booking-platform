<?php

namespace App;

enum OtpPurposeEnum: string
{
    case PASSWORD_RESET = 'password_reset';
    case EMAIL_VERIFICATION = 'email_verification';
}
