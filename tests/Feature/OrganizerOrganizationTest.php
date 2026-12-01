<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\Organizer\OrganizationLinkDTO;
use App\DTOs\Organizer\UpdateOrganizationDTO;
use App\Enums\RoleEnum;
use App\Http\Requests\Organizer\UpdateOrganizationRequest;
use App\Models\Organization;
use App\Models\OrganizationLink;
use App\Models\User;
use App\Repositories\Contracts\OrganizationRepositoryInterface;
use App\Services\OrganizerOrganizationService;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Mockery;
use Tests\TestCase;

class OrganizerOrganizationTest extends TestCase
{
    public function test_guests_are_redirected_from_organization_info_routes(): void
    {
        $this->get('/organizer/organization')->assertRedirect('/login');
        $this->put('/organizer/organization', [
            'organization_name' => 'TournaX Esports',
            'organization_description' => 'Premier grassroots tournament host.',
        ])->assertRedirect('/login');
    }

    public function test_update_organization_request_enforces_required_name_and_10000_character_limit(): void
    {
        $request = new UpdateOrganizationRequest();
        $rules = $request->rules();

        $missingNameValidator = Validator::make([
            'organization_name' => '',
            'organization_description' => 'Valid bio',
        ], $rules);
        $this->assertTrue($missingNameValidator->fails());
        $this->assertArrayHasKey('organization_name', $missingNameValidator->errors()->toArray());

        $overLimitValidator = Validator::make([
            'organization_name' => 'TournaX Esports',
            'organization_description' => str_repeat('A', 10001),
        ], $rules);
        $this->assertTrue($overLimitValidator->fails());
        $this->assertArrayHasKey('organization_description', $overLimitValidator->errors()->toArray());

        $exactLimitValidator = Validator::make([
            'organization_name' => 'TournaX Esports',
            'organization_description' => str_repeat('A', 10000),
        ], $rules);
        $this->assertFalse($exactLimitValidator->fails());

        $nullableDescriptionValidator = Validator::make([
            'organization_name' => 'TournaX Esports',
            'organization_description' => null,
        ], $rules);
        $this->assertFalse($nullableDescriptionValidator->fails());
    }

    public function test_update_organization_request_enforces_contact_email_and_100kb_logo_limit(): void
    {
        $request = new UpdateOrganizationRequest();
        $rules = $request->rules();

        $invalidEmailValidator = Validator::make([
            'organization_name' => 'TournaX Esports',
            'contact_email' => 'not-an-email',
        ], $rules);
        $this->assertTrue($invalidEmailValidator->fails());
        $this->assertArrayHasKey('contact_email', $invalidEmailValidator->errors()->toArray());

        $validEmailValidator = Validator::make([
            'organization_name' => 'TournaX Esports',
            'contact_email' => 'support@tournax.gg',
        ], $rules);
        $this->assertFalse($validEmailValidator->fails());

        $validLogo = UploadedFile::fake()->image('logo.png', 200, 200)->size(100);
        $validLogoValidator = Validator::make([
            'organization_name' => 'TournaX Esports',
            'logo' => $validLogo,
        ], $rules);
        $this->assertFalse($validLogoValidator->fails());

        $oversizeLogo = UploadedFile::fake()->image('logo.png', 200, 200)->size(101);
        $oversizeLogoValidator = Validator::make([
            'organization_name' => 'TournaX Esports',
            'logo' => $oversizeLogo,
        ], $rules);
        $this->assertTrue($oversizeLogoValidator->fails());
        $this->assertArrayHasKey('logo', $oversizeLogoValidator->errors()->toArray());

        $invalidLogoType = UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml');
        $invalidTypeValidator = Validator::make([
            'organization_name' => 'TournaX Esports',
            'logo' => $invalidLogoType,
        ], $rules);
        $this->assertTrue($invalidTypeValidator->fails());
        $this->assertArrayHasKey('logo', $invalidTypeValidator->errors()->toArray());
    }

    public function test_update_organization_request_enforces_up_to_4_links_with_title_20_and_url_200_limits(): void
    {
        $request = new UpdateOrganizationRequest();
        $rules = $request->rules();

        $validFourLinks = Validator::make([
            'organization_name' => 'TournaX Esports',
            'links' => [
                ['title' => str_repeat('A', 20), 'url' => 'https://example.com/' . str_repeat('a', 180)],
                ['title' => 'Discord', 'url' => 'https://discord.gg/tournax'],
                ['title' => 'YouTube', 'url' => 'https://youtube.com/@tournax'],
                ['title' => 'Website', 'url' => 'https://tournax.gg'],
            ],
        ], $rules);
        $this->assertFalse($validFourLinks->fails());

        $fiveLinksValidator = Validator::make([
            'organization_name' => 'TournaX Esports',
            'links' => [
                ['title' => 'Link 1', 'url' => 'https://example.com/1'],
                ['title' => 'Link 2', 'url' => 'https://example.com/2'],
                ['title' => 'Link 3', 'url' => 'https://example.com/3'],
                ['title' => 'Link 4', 'url' => 'https://example.com/4'],
                ['title' => 'Link 5', 'url' => 'https://example.com/5'],
            ],
        ], $rules);
        $this->assertTrue($fiveLinksValidator->fails());
        $this->assertArrayHasKey('links', $fiveLinksValidator->errors()->toArray());

        $overTitleValidator = Validator::make([
            'organization_name' => 'TournaX Esports',
            'links' => [
                ['title' => str_repeat('T', 21), 'url' => 'https://example.com'],
            ],
        ], $rules);
        $this->assertTrue($overTitleValidator->fails());
        $this->assertArrayHasKey('links.0.title', $overTitleValidator->errors()->toArray());

        $overUrlValidator = Validator::make([
            'organization_name' => 'TournaX Esports',
            'links' => [
                ['title' => 'Website', 'url' => 'https://example.com/' . str_repeat('u', 181)],
            ],
        ], $rules);
        $this->assertTrue($overUrlValidator->fails());
        $this->assertArrayHasKey('links.0.url', $overUrlValidator->errors()->toArray());

        $invalidUrlValidator = Validator::make([
            'organization_name' => 'TournaX Esports',
            'links' => [
                ['title' => 'Bad URL', 'url' => 'javascript:alert(1)'],
            ],
        ], $rules);
        $this->assertTrue($invalidUrlValidator->fails());
        $this->assertArrayHasKey('links.0.url', $invalidUrlValidator->errors()->toArray());
    }

    public function test_update_organization_request_authorizes_only_organizers(): void
    {
        $organizer = Mockery::mock(User::class);
        $organizer->shouldReceive('hasRole')
            ->with(RoleEnum::Organizer->value)
            ->andReturn(true);

        $player = Mockery::mock(User::class);
        $player->shouldReceive('hasRole')
            ->with(RoleEnum::Organizer->value)
            ->andReturn(false);

        $organizerRequest = new UpdateOrganizationRequest();
        $organizerRequest->setUserResolver(static fn () => $organizer);
        $this->assertTrue($organizerRequest->authorize());

        $playerRequest = new UpdateOrganizationRequest();
        $playerRequest->setUserResolver(static fn () => $player);
        $this->assertFalse($playerRequest->authorize());
    }

    public function test_update_organization_dto_maps_trimmed_fields_contact_email_logo_and_links(): void
    {
        $logo = UploadedFile::fake()->image('org.png', 100, 100)->size(50);

        $dto = UpdateOrganizationDTO::fromArray([
            'organization_name' => '  TournaX Federation  ',
            'contact_email' => '  team@tournax.gg  ',
            'organization_description' => '   ',
            'remove_logo' => false,
            'links' => [
                ['title' => '  Discord  ', 'url' => '  https://discord.gg/tournax  '],
            ],
        ], $logo);

        $this->assertSame('TournaX Federation', $dto->organizationName);
        $this->assertSame('team@tournax.gg', $dto->contactEmail);
        $this->assertNull($dto->organizationDescription);
        $this->assertSame($logo, $dto->logo);
        $this->assertFalse($dto->removeLogo);
        $this->assertCount(1, $dto->links);
        $this->assertInstanceOf(OrganizationLinkDTO::class, $dto->links[0]);
        $this->assertSame('Discord', $dto->links[0]->title);
        $this->assertSame('https://discord.gg/tournax', $dto->links[0]->url);
        $this->assertSame(0, $dto->links[0]->sortOrder);
    }

    public function test_user_organization_and_link_models_define_separate_table_relationships(): void
    {
        $user = new User();
        $organization = new Organization();
        $organization->logo_path = 'organization-logos/test.png';
        $link = new OrganizationLink();

        $this->assertNotContains('organization_name', $user->getFillable());
        $this->assertNotContains('organization_description', $user->getFillable());
        $this->assertContains('contact_email', $organization->getFillable());
        $this->assertContains('logo_path', $organization->getFillable());
        $this->assertSame('/storage/organization-logos/test.png', $organization->logoPublicUrl());
        $this->assertInstanceOf(HasOne::class, $user->organization());
        $this->assertInstanceOf(BelongsTo::class, $organization->user());
        $this->assertInstanceOf(HasMany::class, $organization->links());
        $this->assertInstanceOf(BelongsTo::class, $link->organization());
        $this->assertSame('organizations', $organization->getTable());
        $this->assertSame('organization_links', $link->getTable());
    }

    public function test_organizer_organization_service_uploads_new_logo_replaces_old_and_supports_removal(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('organization-logos/old.png', 'old-bytes');

        $user = new User();
        $user->id = 42;

        $existing = new Organization();
        $existing->id = 7;
        $existing->user_id = 42;
        $existing->name = 'TournaX Esports';
        $existing->logo_path = 'organization-logos/old.png';

        $newLogo = UploadedFile::fake()->image('new-logo.png', 120, 120)->size(64);
        $uploadDto = new UpdateOrganizationDTO(
            organizationName: 'TournaX Esports',
            organizationDescription: 'Hosting competitive BGMI & Valorant circuits.',
            links: [
                new OrganizationLinkDTO(title: 'Discord', url: 'https://discord.gg/tournax', sortOrder: 0),
            ],
            contactEmail: 'contact@tournax.gg',
            logo: $newLogo,
            removeLogo: false,
        );

        $savedWithLogo = new Organization();
        $savedWithLogo->id = 7;
        $savedWithLogo->user_id = 42;
        $savedWithLogo->name = 'TournaX Esports';
        $savedWithLogo->contact_email = 'contact@tournax.gg';

        $repository = Mockery::mock(OrganizationRepositoryInterface::class);
        $repository->shouldReceive('findByUserId')
            ->twice()
            ->with(42)
            ->andReturn($existing, $savedWithLogo);

        $capturedPath = null;
        $repository->shouldReceive('upsertForUser')
            ->once()
            ->withArgs(function (User $u, UpdateOrganizationDTO $dto, ?string $logoPath) use ($user, $uploadDto, &$capturedPath): bool {
                $capturedPath = $logoPath;

                return $u === $user
                    && $dto === $uploadDto
                    && is_string($logoPath)
                    && str_starts_with($logoPath, 'organization-logos/');
            })
            ->andReturnUsing(function () use ($savedWithLogo, &$capturedPath): Organization {
                $savedWithLogo->logo_path = $capturedPath;

                return $savedWithLogo;
            });

        $service = new OrganizerOrganizationService($repository, app(FilesystemFactory::class));
        $result = $service->updateOrganization($user, $uploadDto);

        $this->assertNotNull($result->logo_path);
        Storage::disk('public')->assertMissing('organization-logos/old.png');
        Storage::disk('public')->assertExists($result->logo_path);

        $removeDto = new UpdateOrganizationDTO(
            organizationName: 'TournaX Esports',
            organizationDescription: null,
            links: [],
            contactEmail: 'contact@tournax.gg',
            logo: null,
            removeLogo: true,
        );

        $repository->shouldReceive('upsertForUser')
            ->once()
            ->with($user, $removeDto, null)
            ->andReturn(new Organization([
                'user_id' => 42,
                'name' => 'TournaX Esports',
                'contact_email' => 'contact@tournax.gg',
                'logo_path' => null,
            ]));

        $removedResult = $service->updateOrganization($user, $removeDto);
        $this->assertNull($removedResult->logo_path);
        Storage::disk('public')->assertMissing($result->logo_path);
    }
}
