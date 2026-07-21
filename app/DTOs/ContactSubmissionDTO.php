<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\ContactStatus;

final class ContactSubmissionDTO
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $subject,
        public readonly string $message,
        public readonly ContactStatus $status,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            name:    trim($data['name']),
            email:   trim(strtolower($data['email'])),
            subject: trim($data['subject']),
            message: trim($data['message']),
            status:  ContactStatus::Pending,
        );
    }
}
