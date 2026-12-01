<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class UpdateProfileDTO
{
    public function __construct(
        public ?string $name,
        public ?string $username,
        public bool $hasUsername = false,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromRequest(array $data): self
    {
        $hasUsername = array_key_exists('username', $data);
        $rawUsername = $hasUsername ? $data['username'] : null;
        $trimmedUsername = is_string($rawUsername) ? trim($rawUsername) : null;

        return new self(
            name:        isset($data['name']) ? trim((string) $data['name']) : null,
            username:    $trimmedUsername === '' ? null : $trimmedUsername,
            hasUsername: $hasUsername,
        );
    }

    /**
     * Return only safe profile fields; email is intentionally excluded and non-editable.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [];

        if ($this->name !== null) {
            $payload['name'] = $this->name;
        }

        if ($this->hasUsername) {
            $payload['username'] = $this->username;
        }

        return $payload;
    }
}
