<?php

declare(strict_types=1);

namespace App\Enums;

enum OtpPurpose: string
{
    case EmailVerification = 'email_verification';
    case PasswordReset     = 'password_reset';
    case AccountDeletion   = 'account_deletion';

    public function mailSubject(): string
    {
        return match($this) {
            self::EmailVerification => 'Your Email Verification OTP',
            self::PasswordReset     => 'Your Password Reset OTP',
            self::AccountDeletion   => 'Confirm Account Deletion',
        };
    }
}
