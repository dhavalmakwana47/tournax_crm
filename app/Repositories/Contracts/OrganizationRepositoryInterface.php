<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\Organizer\UpdateOrganizationDTO;
use App\Models\Organization;
use App\Models\User;

interface OrganizationRepositoryInterface
{
    public function findByUserId(int $userId): ?Organization;

    public function createDefaultForOrganizer(User $user): Organization;

    public function upsertForUser(User $user, UpdateOrganizationDTO $dto, ?string $logoPath = null): Organization;
}
