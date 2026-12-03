<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Exceptions\OtpException;
use App\Mail\EmailOtpMail;
use App\Models\EmailVerification;
use App\Models\OtpConfig;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    /**
     * Generate a fresh OTP, persist it (hashed), and send via email.
     * Always resets attempts and lock. Safe to call for new registrations.
     */
    public function generateAndSend(User $user, OtpPurpose $purpose = OtpPurpose::EmailVerification): void
    {
        $plainOtp = $this->generateOtp();
        $now      = now();

        EmailVerification::updateOrCreate(
            ['user_id' => $user->id],
            [
                'otp'                 => Hash::make($plainOtp),
                'expires_at'          => $now->copy()->addMinutes(OtpConfig::EXPIRY_MINUTES),
                'attempts'            => 0,
                'otp_locked_until'    => null,
                'last_sent_at'        => $now,
                'resend_count'        => 0,
                'resend_window_start' => $now,
            ]
        );

        Mail::to($user->email)->send(new EmailOtpMail($plainOtp, $user->name, $purpose));
    }

    /**
     * Verify the submitted OTP against the stored hash.
     *
     * Flow:
     * - If locked → still in cooldown → tell user to wait OR auto-send new OTP if cooldown passed
     * - If max attempts reached → apply 5-min lock → tell user wait time
     * - If expired → throw expired
     * - If wrong → increment attempts; if now at max → apply lock
     *
     * @throws OtpException
     */
    public function verify(User $user, string $plainOtp): void
    {
        $record = $user->emailVerification;

        if ($record === null) {
            throw OtpException::invalid();
        }

        // If previously locked: check if cooldown has passed
        if ($record->otp_locked_until !== null) {
            if ($record->isLocked()) {
                // Still locked — tell user to wait
                throw OtpException::lockedWithWait($record->lockMinutesRemaining());
            }

            // Cooldown passed — auto-generate and send a fresh OTP
            $this->generateAndSend($user);
            throw OtpException::expired(); // signal to client: new OTP sent, use fresh one
        }

        if ($record->isExpired()) {
            throw OtpException::expired();
        }

        if (! Hash::check($plainOtp, $record->otp)) {
            $newAttempts = $record->attempts + 1;
            $record->increment('attempts');

            // On reaching max attempts → lock for cooldown period
            if ($newAttempts >= OtpConfig::MAX_ATTEMPTS) {
                $record->update(['otp_locked_until' => now()->addMinutes(OtpConfig::RESEND_COOLDOWN_MINUTES)]);
                throw OtpException::lockedWithWait(OtpConfig::RESEND_COOLDOWN_MINUTES . ' minute(s)');
            }

            $remaining = OtpConfig::MAX_ATTEMPTS - $newAttempts;
            throw OtpException::attemptsRemaining($remaining);
        }

        // Success — delete the OTP record
        $record->delete();
    }

    /**
     * Resend OTP manually.
     * Enforces 5-min cooldown between resends and 3-resend-per-15-min window.
     *
     * @throws OtpException
     */
    public function resend(User $user, OtpPurpose $purpose = OtpPurpose::EmailVerification): void
    {
        $record = $user->emailVerification;

        // Enforce cooldown between resend requests
        if ($record !== null && $record->last_sent_at !== null) {
            $secondsSinceLast = (int) $record->last_sent_at->diffInSeconds(now(), false);
            $cooldownSeconds  = OtpConfig::RESEND_COOLDOWN_SECONDS;

            if ($secondsSinceLast < $cooldownSeconds) {
                $waitSeconds = max(1, $cooldownSeconds - $secondsSinceLast);
                throw OtpException::resendCooldown($waitSeconds);
            }
        }

        if ($record !== null && $record->hasExceededResendLimit()) {
            throw OtpException::tooManyResends();
        }

        $this->sendFresh($user, $record, $purpose);
    }

    /** Internal: send fresh OTP preserving resend window counters. */
    private function sendFresh(User $user, ?EmailVerification $record, OtpPurpose $purpose = OtpPurpose::EmailVerification): void
    {
        $plainOtp    = $this->generateOtp();
        $now         = now();
        $windowStart = $record?->resend_window_start;
        $isNewWindow = $windowStart === null
            || $windowStart->diffInMinutes($now) >= OtpConfig::RESEND_WINDOW_MINUTES;

        EmailVerification::updateOrCreate(
            ['user_id' => $user->id],
            [
                'otp'                 => Hash::make($plainOtp),
                'expires_at'          => $now->copy()->addMinutes(OtpConfig::EXPIRY_MINUTES),
                'attempts'            => 0,
                'otp_locked_until'    => null,
                'last_sent_at'        => $now,
                'resend_count'        => $isNewWindow ? 1 : (($record?->resend_count ?? 0) + 1),
                'resend_window_start' => $isNewWindow ? $now : $windowStart,
            ]
        );

        Mail::to($user->email)->send(new EmailOtpMail($plainOtp, $user->name, $purpose));
    }

    private function generateOtp(): string
    {
        return str_pad(
            (string) random_int(0, (int) str_repeat('9', OtpConfig::OTP_LENGTH)),
            OtpConfig::OTP_LENGTH,
            '0',
            STR_PAD_LEFT
        );
    }
}
