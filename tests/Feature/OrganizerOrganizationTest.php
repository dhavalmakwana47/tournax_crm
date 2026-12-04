<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\Organizer\OrganizationLinkDTO;
use App\DTOs\Organizer\UpdateOrganizationDTO;
use App\DTOs\RegisterDTO;
use App\Enums\RoleEnum;
use App\Http\Requests\Organizer\UpdateOrganizationRequest;
use App\Models\Organization;
use App\Models\OrganizationLink;
use App\Models\User;
use App\Models\UserSubscription;
use App\Repositories\Contracts\OrganizationRepositoryInterface;
use App\Repositories\Contracts\OrganizerSubscriptionRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\OrganizerOrganizationService;
use App\Services\OrganizerSubscriptionService;
use App\Services\OtpService;
use App\Services\RazorpayService;
use App\Services\RegistrationService;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class OrganizerOrganizationTest extends TestCase
{
    public function test_guests_are_redirected_from_organization_info_routes(): void
    {
        $this->get('/organizer/organization')->assertRedirect(route('portal.login', ['role' => 'organizer']));
        $this->put('/organizer/organization', [
            'organization_name' => 'TournaX Esports',
            'organization_description' => 'Premier grassroots tournament host.',
        ])->assertRedirect(route('portal.login', ['role' => 'organizer']));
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

    public function test_update_organization_request_normalizes_crlf_newlines_before_10000_char_validation(): void
    {
        // 9,849 text chars + 100 LF newlines = 9,949 browser chars, serialized as 10,049 CRLF chars in FormData
        $crlfDescription = str_repeat("Paragraph\r\n", 100) . str_repeat('X', 8949);
        $this->assertSame(10049, mb_strlen($crlfDescription));

        $request = UpdateOrganizationRequest::create('/organizer/organization', 'POST', [
            'organization_name'        => 'TournaX Esports',
            'organization_description' => $crlfDescription,
        ]);
        $request->setContainer($this->app);

        $reflection = new \ReflectionMethod($request, 'prepareForValidation');
        $reflection->setAccessible(true);
        $reflection->invoke($request);

        $validator = Validator::make($request->all(), $request->rules());
        $this->assertFalse($validator->fails());
        $this->assertSame(9949, mb_strlen((string) $request->input('organization_description')));
    }

    public function test_update_organization_request_validates_visible_length_for_rich_text_html(): void
    {
        $request = new UpdateOrganizationRequest();
        $rules = $request->rules();

        // 9,949 visible characters formatted with HTML tags (>10,000 raw bytes, <=10,000 visible chars)
        $richHtmlUnderLimit = '<h2>Leaderboard</h2>' . str_repeat('<p><strong>Team</strong> ' . str_repeat('X', 88) . '</p>', 100) . '<p>' . str_repeat('Z', 538) . '</p>';
        $this->assertGreaterThan(10000, mb_strlen($richHtmlUnderLimit));

        $validRichValidator = Validator::make([
            'organization_name'        => 'TournaX Esports',
            'organization_description' => $richHtmlUnderLimit,
        ], $rules);
        $this->assertFalse($validRichValidator->fails());

        $richHtmlOverLimit = '<h2>Title</h2><p>' . str_repeat('A', 9996) . '</p>';
        $overRichValidator = Validator::make([
            'organization_name'        => 'TournaX Esports',
            'organization_description' => $richHtmlOverLimit,
        ], $rules);
        $this->assertTrue($overRichValidator->fails());
        $this->assertArrayHasKey('organization_description', $overRichValidator->errors()->toArray());
    }

    public function test_update_organization_dto_sanitizes_rich_html_and_preserves_safe_formatting(): void
    {
        $dirtyHtml = '<h2>About Us</h2><script>alert(1)</script><p onclick="steal()">Welcome <strong>Players</strong> &amp; <a href="javascript:alert(1)">Bad</a> <a href="https://tournax.gg">Good</a></p><ul><li><p>Fair play</p></li></ul>';

        $dto = UpdateOrganizationDTO::fromArray([
            'organization_name'        => 'TournaX Federation',
            'organization_description' => $dirtyHtml,
        ]);

        $this->assertNotNull($dto->organizationDescription);
        $this->assertStringContainsString('<h2>About Us</h2>', $dto->organizationDescription);
        $this->assertStringContainsString('<strong>Players</strong>', $dto->organizationDescription);
        $this->assertStringContainsString('<ul><li><p>Fair play</p></li></ul>', $dto->organizationDescription);
        $this->assertStringContainsString('href="https://tournax.gg"', $dto->organizationDescription);
        $this->assertStringNotContainsString('<script>', $dto->organizationDescription);
        $this->assertStringNotContainsString('onclick', $dto->organizationDescription);
        $this->assertStringNotContainsString('javascript:', $dto->organizationDescription);

        $emptyEditorDto = UpdateOrganizationDTO::fromArray([
            'organization_name'        => 'TournaX Federation',
            'organization_description' => '<p></p>',
        ]);
        $this->assertNull($emptyEditorDto->organizationDescription);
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

    public function test_registration_service_creates_default_organization_only_for_organizer_role(): void
    {
        $organizerDto = RegisterDTO::fromRequest([
            'role'     => 'organizer',
            'name'     => 'Chennai Esports',
            'username' => 'chennai_esports',
            'email'    => 'ops@chennaiesports.gg',
            'password' => 'StrongPass1!',
        ]);

        $organizerUser = new User([
            'name'  => 'Chennai Esports',
            'email' => 'ops@chennaiesports.gg',
        ]);
        $organizerUser->id = 101;

        $playerDto = RegisterDTO::fromRequest([
            'role'     => 'player',
            'name'     => 'Rogue Player',
            'username' => 'rogue_gg',
            'email'    => 'rogue@player.gg',
            'password' => 'StrongPass1!',
        ]);

        $playerUser = new User([
            'name'  => 'Rogue Player',
            'email' => 'rogue@player.gg',
        ]);
        $playerUser->id = 102;

        $otpService = Mockery::mock(OtpService::class);
        $otpService->shouldReceive('generateAndSend')->once()->with($organizerUser);
        $otpService->shouldReceive('generateAndSend')->once()->with($playerUser);

        $userRepo = Mockery::mock(UserRepositoryInterface::class);
        $userRepo->shouldReceive('findUnverifiedByEmail')->once()->with('ops@chennaiesports.gg')->andReturn(null);
        $userRepo->shouldReceive('createUserWithRole')->once()->with($organizerDto, RoleEnum::Organizer)->andReturn($organizerUser);
        $userRepo->shouldReceive('findUnverifiedByEmail')->once()->with('rogue@player.gg')->andReturn(null);
        $userRepo->shouldReceive('createUserWithRole')->once()->with($playerDto, RoleEnum::Player)->andReturn($playerUser);

        $orgRepo = Mockery::mock(OrganizationRepositoryInterface::class);
        $orgRepo->shouldReceive('createDefaultForOrganizer')
            ->once()
            ->with($organizerUser)
            ->andReturn(new Organization([
                'user_id'       => 101,
                'name'          => 'Chennai Esports',
                'contact_email' => 'ops@chennaiesports.gg',
            ]));

        $freePlan = new \App\Models\SubscriptionPlan(['slug' => 'free-starter', 'name' => 'Free Starter']);
        $freePlan->id = 1;

        $subRepo = Mockery::mock(OrganizerSubscriptionRepositoryInterface::class);
        $subRepo->shouldReceive('findFreePlan')->once()->andReturn($freePlan);
        $subRepo->shouldReceive('createFreeSubscription')->once()->with(101, 1)->andReturn(new UserSubscription(['user_id' => 101, 'plan_id' => 1]));

        $subscriptionService = new OrganizerSubscriptionService($subRepo, new RazorpayService());

        DB::shouldReceive('transaction')->andReturnUsing(static fn (callable $cb) => $cb());

        $service = new RegistrationService($otpService, $userRepo, $orgRepo, $subscriptionService);

        $createdOrganizer = $service->register($organizerDto);
        $createdPlayer = $service->register($playerDto);

        $this->assertSame(101, $createdOrganizer->id);
        $this->assertSame(102, $createdPlayer->id);
    }

    public function test_organizer_organization_edit_defaults_to_user_name_and_email_when_organization_is_missing(): void
    {
        $organizer = new User([
            'name'  => 'Chennai Esports Lead',
            'email' => 'lead@chennaiesports.gg',
        ]);
        $organizer->id = 88;
        $organizer->setRelation('roles', new EloquentCollection());
        $organizer->setRelation('organization', null);

        $this->withoutMiddleware(RoleMiddleware::class);

        $orgRepo = Mockery::mock(OrganizationRepositoryInterface::class);
        $orgRepo->shouldReceive('findByUserId')
            ->once()
            ->with(88)
            ->andReturn(null);
        $this->app->instance(OrganizationRepositoryInterface::class, $orgRepo);

        $this->actingAs($organizer)
            ->get('/organizer/organization')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Organizer/Organization/Edit')
                ->where('organization.organization_name', 'Chennai Esports Lead')
                ->where('organization.contact_email', 'lead@chennaiesports.gg')
            );
    }
}
