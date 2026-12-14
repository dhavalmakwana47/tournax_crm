<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class UpdateProfileDTO
{
    public function __construct(
        public ?string $name,
        public ?string $username,
        public bool $hasUsername = false,
        public ?string $avatar = null,
        public bool $hasAvatar = false,
        public ?string $geminiApiKey = null,
        public bool $hasGeminiApiKey = false,
        public bool $clearGeminiApiKey = false,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromRequest(array $data): self
    {
        $hasUsername     = array_key_exists('username', $data);
        $rawUsername     = $hasUsername ? $data['username'] : null;
        $trimmedUsername = is_string($rawUsername) ? trim($rawUsername) : null;

        $hasAvatar     = array_key_exists('avatar', $data);
        $rawAvatar     = $hasAvatar ? $data['avatar'] : null;
        $trimmedAvatar = is_string($rawAvatar) ? trim($rawAvatar) : null;

        $hasApiKey     = array_key_exists('gemini_api_key', $data);
        $rawApiKey     = $hasApiKey ? $data['gemini_api_key'] : null;
        $trimmedApiKey = is_string($rawApiKey) ? trim($rawApiKey) : null;

        return new self(
            name:              isset($data['name']) ? trim((string) $data['name']) : null,
            username:          $trimmedUsername === '' ? null : $trimmedUsername,
            hasUsername:       $hasUsername,
            avatar:            $trimmedAvatar === '' ? null : $trimmedAvatar,
            hasAvatar:         $hasAvatar,
            geminiApiKey:      $trimmedApiKey === '' ? null : $trimmedApiKey,
            hasGeminiApiKey:   $hasApiKey,
            clearGeminiApiKey: filter_var($data['clear_gemini_api_key'] ?? false, FILTER_VALIDATE_BOOLEAN),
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

        if ($this->hasAvatar && $this->avatar !== null) {
            $payload['avatar'] = $this->avatar;
        }

        if ($this->clearGeminiApiKey) {
            $payload['gemini_api_key'] = null;
        } elseif ($this->hasGeminiApiKey && $this->geminiApiKey !== null) {
            $payload['gemini_api_key'] = $this->geminiApiKey;
        }

        return $payload;
    }
}
