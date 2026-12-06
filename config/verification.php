<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Account Verification Codes
    |--------------------------------------------------------------------------
    |
    | Six-digit, single-use codes. A six-digit code is emailed through the
    | configured mailer (Gmail SMTP). A new request invalidates any earlier
    | unused code. SMS verification is not used; accounts verify by email.
    |
    */

    'code_ttl_minutes' => env('VERIFICATION_CODE_TTL_MINUTES', 10),

    'resend_seconds' => env('VERIFICATION_RESEND_SECONDS', 60),

    'max_attempts' => env('VERIFICATION_MAX_ATTEMPTS', 5),

];
