<?php

declare(strict_types=1);

namespace App\DTOs\Player;

final readonly class StorePushSubscriptionDTO
{
    public function __construct(
        public string $endpoint,
        public string $publicKey,
        public string $authToken,
        public string $contentEncoding = 'aes128gcm',
        public ?string $userAgent = null,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated, ?string $userAgent = null): self
    {
        return new self(
            endpoint:        (string) $validated['endpoint'],
            publicKey:       (string) $validated['public_key'],
            authToken:       (string) $validated['auth_token'],
            contentEncoding: (string) ($validated['content_encoding'] ?? 'aes128gcm'),
            userAgent:       $userAgent !== null ? mb_substr($userAgent, 0, 255) : null,
        );
    }
}

