<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\Organizer\OrganizationLinkDTO;
use App\DTOs\Organizer\UpdateOrganizationDTO;
use App\Models\Organization;
use App\Models\User;
use App\Repositories\Contracts\OrganizationRepositoryInterface;
use Illuminate\Support\Facades\DB;

class OrganizationRepository implements OrganizationRepositoryInterface
{
    public function findByUserId(int $userId): ?Organization
    {
        return Organization::with('links')->where('user_id', $userId)->first();
    }

    public function createDefaultForOrganizer(User $user): Organization
    {
        $trimmedName = trim((string) $user->name);
        $defaultName = mb_substr($trimmedName !== '' ? $trimmedName : (string) $user->email, 0, 150);
        $defaultEmail = mb_substr(trim((string) $user->email), 0, 255);

        return Organization::firstOrCreate(
            ['user_id' => $user->id],
            [
                'name'          => $defaultName,
                'contact_email' => $defaultEmail !== '' ? $defaultEmail : null,
            ],
        );
    }

    public function upsertForUser(User $user, UpdateOrganizationDTO $dto, ?string $logoPath = null): Organization
    {
        return DB::transaction(function () use ($user, $dto, $logoPath): Organization {
            $organization = Organization::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'name'          => $dto->organizationName,
                    'contact_email' => $dto->contactEmail,
                    'description'   => $dto->organizationDescription,
                    'logo_path'     => $logoPath,
                ],
            );

            $organization->links()->delete();

            if (! empty($dto->links)) {
                $organization->links()->createMany(
                    array_map(
                        static fn (OrganizationLinkDTO $link): array => [
                            'title'      => $link->title,
                            'url'        => $link->url,
                            'sort_order' => $link->sortOrder,
                        ],
                        $dto->links,
                    ),
                );
            }

            return $organization->load('links');
        });
    }
}
