<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\Organizer\UpdateOrganizationDTO;
use App\Models\Organization;
use App\Models\User;
use App\Repositories\Contracts\OrganizationRepositoryInterface;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Support\Facades\Log;

class OrganizerOrganizationService
{
    private const LOGO_DIRECTORY = 'organization-logos';
    private const PUBLIC_DISK = 'public';

    public function __construct(
        private readonly OrganizationRepositoryInterface $organizationRepository,
        private readonly FilesystemFactory $filesystem,
    ) {}

    public function getForUser(User $user): ?Organization
    {
        return $this->organizationRepository->findByUserId($user->id);
    }

    public function updateOrganization(User $user, UpdateOrganizationDTO $dto): Organization
    {
        $existing = $this->organizationRepository->findByUserId($user->id);
        $logoPath = $this->resolveLogoPath($existing, $dto);

        $organization = $this->organizationRepository->upsertForUser($user, $dto, $logoPath);

        Log::info('Organizer updated organisation info', [
            'organization_id'   => $organization->id,
            'user_id'           => $user->id,
            'organization_name' => $organization->name,
        ]);

        return $organization;
    }

    private function resolveLogoPath(?Organization $existing, UpdateOrganizationDTO $dto): ?string
    {
        $disk = $this->filesystem->disk(self::PUBLIC_DISK);
        $currentPath = $existing?->logo_path;

        if ($dto->logo !== null) {
            $storedPath = $disk->putFile(self::LOGO_DIRECTORY, $dto->logo);

            if ($currentPath && $currentPath !== $storedPath) {
                $disk->delete($currentPath);
            }

            return is_string($storedPath) ? $storedPath : $currentPath;
        }

        if ($dto->removeLogo) {
            if ($currentPath) {
                $disk->delete($currentPath);
            }

            return null;
        }

        return $currentPath;
    }
}
