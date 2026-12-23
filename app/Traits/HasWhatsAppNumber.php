<?php

declare(strict_types=1);

namespace App\Traits;

trait HasWhatsAppNumber
{
    public function whatsappDigits(): ?string
    {
        $raw = $this->whatsapp_number ?? null;
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        return strlen($digits) >= 7 ? $digits : null;
    }

    public static function normalizeWhatsAppInput(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $normalized = trim((string) preg_replace('/[\s\-]+/', '', $value));

        return $normalized !== '' ? $normalized : null;
    }
}

