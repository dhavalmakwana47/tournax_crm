<?php

declare(strict_types=1);

namespace App\Mail;

use App\Enums\OtpPurpose;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string     $otp,
        public readonly string     $userName,
        public readonly OtpPurpose $purpose       = OtpPurpose::EmailVerification,
        public readonly int        $expiryMinutes = 10,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->purpose->mailSubject());
    }

    public function content(): Content
    {
        return new Content(view: 'emails.otp');
    }
}
