<?php

declare(strict_types=1);

namespace App\DTOs\Organizer;

final readonly class OrganizationLinkDTO
{
    public function __construct(
        public string $title,
        public string $url,
        public int $sortOrder = 0,
    ) {}
}

