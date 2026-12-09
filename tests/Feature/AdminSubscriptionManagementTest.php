<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\Admin\AdminAssignSubscriptionDTO;
use App\DTOs\Admin\AdminUpdateSubscriptionStatusDTO;
use App\Enums\PaymentProvider;
use App\Enums\PaymentType;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\SubscriptionStatus;
use App\Exceptions\UserSubscriptionException;
use App\Http\Requests\Admin\AdminAssignSubscriptionRequest;
use App\Http\Requests\Admin\AdminSubscriptionFilterRequest;
use App\Http\Requests\Admin\AdminUpdateSubscriptionStatusRequest;
use App\Models\Organization;
use App\Models\SubscriptionFeature;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use App\Repositories\Contracts\AdminSubscriptionRepositoryInterface;
use App\Repositories\Contracts\SubscriptionFeatureRepositoryInterface;
use App\Repositories\Contracts\SubscriptionPlanRepositoryInterface;
use App\Services\Admin\AdminSubscriptionService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Mockery;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminSubscriptionManagementTest extends TestCase
{
    /**
     * @param list<string> $allowedPermissions
     */
    private function fakeUser(string $role, array $allowedPermissions = []): User
    {
        $user = new class extends User {
            public string $assignedRole = '';

            /** @var list<string> */
            public array $allowedPermissions = [];

            public function hasRole($roles, ?string $guard = null): bool
            {
                $targets = is_string($roles) ? explode('|', $roles) : (array) $roles;

                return in_array($this->assignedRole, $targets, true);
            }

            public function hasAnyRole(...$roles): bool
            {
                $flat = is_array($roles[0] ?? null) ? $roles[0] : $roles;

                return in_array($this->assignedRole, $flat, true);
            }

            public function getRoleNames(): Collection
            {
                return collect([$this->assignedRole]);
            }

            public function can($abilities, $arguments = []): bool
            {
                return in_array((string) $abilities, $this->allowedPermissions, true);
            }
        };

        $user->assignedRole       = $role;
        $user->allowedPermissions = $allowedPermissions;
        $user->id                 = 1;
        $user->name               = 'Super Admin';
        $user->email              = 'admin@tournax.gg';

        return $user;
    }

    private function suppressSpatiePermissionQueries(): void
    {
        $registrar = $this->app->make(PermissionRegistrar::class);
        $prop      = new \ReflectionProperty($registrar, 'permissions');
        $prop->setAccessible(true);
        $prop->setValue($registrar, new EloquentCollection());

        Gate::before(static fn (User $user, string $ability): bool => $user->can($ability));
    }

    public function test_guests_are_redirected_from_admin_subscription_routes(): void
    {
        $this->get('/admin/subscriptions')->assertRedirect('/login');
        $this->get('/admin/subscriptions/datatable')->assertRedirect('/login');
        $this->patch('/admin/subscriptions/1/status', ['status' => 'active'])->assertRedirect('/login');
    }

    public function test_non_admin_users_cannot_access_admin_subscription_routes(): void
    {
        $organizer = $this->fakeUser(RoleEnum::Organizer->value, [PermissionEnum::SubscriptionsView->value]);

        $this->actingAs($organizer)
            ->get('/admin/subscriptions')
            ->assertForbidden();
    }

    public function test_admin_can_view_purchased_subscriptions_index_page(): void
    {
        $this->withoutMiddleware(PermissionMiddleware::class);
        $this->suppressSpatiePermissionQueries();

        $admin = $this->fakeUser(RoleEnum::SuperAdmin->value, [
            PermissionEnum::SubscriptionsView->value,
            PermissionEnum::SubscriptionsEdit->value,
        ]);

        $plan               = new SubscriptionPlan(['name' => 'Pro Organizer', 'slug' => 'pro-organizer', 'is_custom' => false]);
        $plan->id           = 2;
        $feature            = new SubscriptionFeature(['name' => 'Live Scorer & OBS Overlay']);
        $feature->id        = 5;
        $assignUser         = new User(['name' => 'Organizer Two', 'email' => 'org2@tournax.gg']);
        $assignUser->id     = 20;
        $assignUser->setRelation('organization', null);

        $subRepo = Mockery::mock(AdminSubscriptionRepositoryInterface::class);
        $subRepo->shouldReceive('searchUsersForAssignment')->once()->with(null, 50)->andReturn(new EloquentCollection([$assignUser]));
        $subRepo->shouldReceive('countAllGroupedByStatus')->once()->andReturn([
            'all'       => 4,
            'active'    => 2,
            'pending'   => 1,
            'expired'   => 1,
            'cancelled' => 0,
        ]);
        $subRepo->shouldReceive('getPaidSummary')->once()->andReturn([
            'paid_active'    => 2,
            'razorpay_total' => 3,
        ]);

        $planRepo = Mockery::mock(SubscriptionPlanRepositoryInterface::class);
        $planRepo->shouldReceive('all')->once()->andReturn(new EloquentCollection([$plan]));

        $featureRepo = Mockery::mock(SubscriptionFeatureRepositoryInterface::class);
        $featureRepo->shouldReceive('all')->once()->andReturn(new EloquentCollection([$feature]));

        $this->app->instance(AdminSubscriptionRepositoryInterface::class, $subRepo);
        $this->app->instance(SubscriptionPlanRepositoryInterface::class, $planRepo);
        $this->app->instance(SubscriptionFeatureRepositoryInterface::class, $featureRepo);

        $response = $this->actingAs($admin)->get('/admin/subscriptions');

        $response->assertOk();
        $response->assertSee('Purchased Subscriptions');
        $response->assertSee('Assign Plan / Custom');
        $response->assertSee('Pro Organizer');
    }

    public function test_filter_and_update_requests_validate_enum_inputs(): void
    {
        $filterRules = (new AdminSubscriptionFilterRequest())->rules();
        $badFilter   = Validator::make([
            'status'           => 'invalid_status',
            'payment_provider' => 'stripe',
            'payment_type'     => 'weekly',
        ], $filterRules);

        $this->assertTrue($badFilter->fails());
        $this->assertArrayHasKey('status', $badFilter->errors()->toArray());
        $this->assertArrayHasKey('payment_provider', $badFilter->errors()->toArray());
        $this->assertArrayHasKey('payment_type', $badFilter->errors()->toArray());

        $goodFilter = Validator::make([
            'status'           => SubscriptionStatus::Active->value,
            'payment_provider' => PaymentProvider::Razorpay->value,
            'payment_type'     => PaymentType::Subscription->value,
        ], $filterRules);
        $this->assertFalse($goodFilter->fails());

        $updateRules = (new AdminUpdateSubscriptionStatusRequest())->rules();
        $badUpdate   = Validator::make(['status' => 'unknown'], $updateRules);
        $this->assertTrue($badUpdate->fails());
    }

    public function test_admin_can_update_subscription_status_via_controller_json(): void
    {
        $this->withoutMiddleware(PermissionMiddleware::class);
        $this->suppressSpatiePermissionQueries();

        $admin = $this->fakeUser(RoleEnum::SuperAdmin->value, [PermissionEnum::SubscriptionsEdit->value]);

        $org = new Organization(['name' => 'Apex Esports']);
        $user = new User(['name' => 'Org User', 'email' => 'org@apex.gg']);
        $user->setRelation('organization', $org);
        $plan = new SubscriptionPlan(['name' => 'Pro Organizer']);

        $existing     = new UserSubscription(['user_id' => 15, 'plan_id' => 2, 'status' => SubscriptionStatus::Pending]);
        $existing->id = 42;
        $existing->setRelation('user', $user);
        $existing->setRelation('plan', $plan);

        $updated     = new UserSubscription(['user_id' => 15, 'plan_id' => 2, 'status' => SubscriptionStatus::Active]);
        $updated->id = 42;
        $updated->setRelation('user', $user);
        $updated->setRelation('plan', $plan);

        $subRepo = Mockery::mock(AdminSubscriptionRepositoryInterface::class);
        $subRepo->shouldReceive('findById')->once()->with(42)->andReturn($existing);
        $subRepo->shouldReceive('updateStatus')->once()->with($existing, SubscriptionStatus::Active)->andReturn($updated);
        $subRepo->shouldReceive('countAllGroupedByStatus')->once()->andReturn([
            'all'       => 1,
            'active'    => 1,
            'pending'   => 0,
            'expired'   => 0,
            'cancelled' => 0,
        ]);
        $subRepo->shouldReceive('getPaidSummary')->once()->andReturn([
            'paid_active'    => 1,
            'razorpay_total' => 1,
        ]);

        $this->app->instance(AdminSubscriptionRepositoryInterface::class, $subRepo);

        $response = $this->actingAs($admin)
            ->patchJson('/admin/subscriptions/42/status', ['status' => SubscriptionStatus::Active->value]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('statusCounts.active', 1)
            ->assertJsonPath('paidSummary.paid_active', 1);
    }

    public function test_service_throws_user_subscription_exception_when_not_found(): void
    {
        $subRepo = Mockery::mock(AdminSubscriptionRepositoryInterface::class);
        $subRepo->shouldReceive('findById')->once()->with(999)->andThrow(new ModelNotFoundException());

        $planRepo    = Mockery::mock(SubscriptionPlanRepositoryInterface::class);
        $featureRepo = Mockery::mock(SubscriptionFeatureRepositoryInterface::class);

        $service = new AdminSubscriptionService($subRepo, $planRepo, $featureRepo);

        $this->expectException(UserSubscriptionException::class);
        $this->expectExceptionMessage('User subscription #999 was not found.');

        $service->updateStatus(999, new AdminUpdateSubscriptionStatusDTO(SubscriptionStatus::Active), 1);
    }

    public function test_assign_request_validates_custom_and_existing_modes(): void
    {
        $rules = (new AdminAssignSubscriptionRequest())->rules();
        $rules['user_id'] = ['required', 'integer'];
        $rules['plan_id'] = ['required_if:mode,existing', 'nullable', 'integer'];

        $missingCustomName = Validator::make([
            'user_id'    => 10,
            'mode'       => 'custom',
            'status'     => 'active',
            'start_date' => '2026-12-09',
            'end_date'   => '2026-12-01',
        ], $rules);

        $this->assertTrue($missingCustomName->fails());
        $this->assertArrayHasKey('custom_plan_name', $missingCustomName->errors()->toArray());
        $this->assertArrayHasKey('end_date', $missingCustomName->errors()->toArray());
    }

    public function test_admin_service_can_create_custom_plan_and_assign_to_user(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(static fn (callable $cb) => $cb());

        $customPlan     = new SubscriptionPlan(['name' => 'Partner Enterprise', 'is_custom' => true]);
        $customPlan->id = 77;

        $user = new User(['name' => 'Apex Owner', 'email' => 'apex@tournax.gg']);
        $assigned     = new UserSubscription(['user_id' => 15, 'plan_id' => 77, 'status' => SubscriptionStatus::Active]);
        $assigned->id = 91;
        $assigned->setRelation('user', $user);
        $assigned->setRelation('plan', $customPlan);

        $subRepo = Mockery::mock(AdminSubscriptionRepositoryInterface::class);
        $subRepo->shouldReceive('createCustomPlan')
            ->once()
            ->withArgs(static fn (array $planData, array $pivot): bool => $planData['name'] === 'Partner Enterprise'
                && (float) $planData['price'] === 1500.0
                && $planData['max_teams'] === 128
                && ($pivot[5]['value'] ?? null) === 'Yes')
            ->andReturn($customPlan);

        $subRepo->shouldReceive('assignToUser')
            ->once()
            ->withArgs(static fn (array $subData, bool $cancelPrev): bool => $subData['user_id'] === 15
                && $subData['plan_id'] === 77
                && $subData['payment_provider'] === PaymentProvider::Manual->value
                && $subData['provider_subscription_id'] === 'Partner Comp'
                && $cancelPrev === true)
            ->andReturn($assigned);

        $planRepo    = Mockery::mock(SubscriptionPlanRepositoryInterface::class);
        $featureRepo = Mockery::mock(SubscriptionFeatureRepositoryInterface::class);

        $service = new AdminSubscriptionService($subRepo, $planRepo, $featureRepo);
        $result  = $service->assignSubscription(AdminAssignSubscriptionDTO::fromRequest([
            'user_id'                => 15,
            'mode'                   => 'custom',
            'custom_plan_name'       => 'Partner Enterprise',
            'custom_price'           => '1500',
            'custom_currency'        => 'INR',
            'custom_max_tournaments' => '10',
            'custom_max_teams'       => '128',
            'features'               => [5 => ['enabled' => true, 'value' => 'Yes']],
            'status'                 => 'active',
            'start_date'             => '2026-12-09',
            'end_date'               => '2027-03-09',
            'reference_note'         => 'Partner Comp',
            'cancel_previous_active' => true,
        ]), 1);

        $this->assertSame(91, $result->id);
        $this->assertSame('Partner Enterprise', $result->plan->name);
    }

    public function test_guests_cannot_hit_admin_subscription_assign_or_user_search_routes(): void
    {
        $this->get('/admin/subscriptions/users/search')->assertRedirect('/login');
        $this->post('/admin/subscriptions', [])->assertRedirect('/login');
    }
}

