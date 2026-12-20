<?php

return [
    'otp_expiry_minutes' => (int) env('OTP_EXPIRY_MINUTES', 10),
    'max_otp_guess_attempts' => (int) env('MAX_OTP_GUESS_ATTEMPTS', 3),
    'request_otp_cooldown_time_in_seconds' => (int) env('REQUEST_OTP_COOLDOWN_TIME_IN_SECONDS', 60),
];
