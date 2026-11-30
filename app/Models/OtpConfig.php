<?php

declare(strict_types=1);

namespace App\Models;

class OtpConfig
{
    public const OTP_LENGTH              = 6;
    public const EXPIRY_MINUTES          = 10;
    public const MAX_ATTEMPTS            = 5;
    public const RESEND_COOLDOWN_MINUTES = 5;
    public const RESEND_COOLDOWN_SECONDS = 60;
    public const RESEND_WINDOW_MINUTES   = 15;
    public const MAX_RESENDS_PER_WINDOW  = 3;
    public const MAX_RESENDS             = 3;
}
