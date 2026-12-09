<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Admin\AdminAssignSubscriptionDTO;
use App\DTOs\Admin\AdminSubscriptionFilterDTO;
use App\DTOs\Admin\AdminUpdateSubscriptionStatusDTO;
use App\Exceptions\UserSubscriptionException;
use App\Http\Requests\Admin\AdminAssignSubscriptionRequest;
use App\Http\Requests\Admin\AdminSubscriptionFilterRequest;
use App\Http\Requests\Admin\AdminUpdateSubscriptionStatusRequest;
use App\Http\Resources\Admin\AdminUserSubscriptionResource;
use App\Models\User;
use App\Models\UserSubscription;
use App\Services\Admin\AdminSubscriptionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSubscriptionController extends Controller
{
    public function __construct(
        private readonly AdminSubscriptionService $service,
    ) {}

    public function index(): View
    {
        return view('admin.subscriptions.index', $this->service->getIndexPayload());
    }

    public function datatable(AdminSubscriptionFilterRequest $request): JsonResponse
    {
        $dto   = AdminSubscriptionFilterDTO::fromRequest($request->validated());
        $query = $this->service->getDatatableQuery($dto);

        return datatables()->eloquent($query)
            ->addColumn('user_name', static fn (UserSubscription $s): string => $s->user?->name ?? 'Unknown')
            ->addColumn('user_email', static fn (UserSubscription $s): string => $s->user?->email ?? '')
            ->addColumn('organization_name', static fn (UserSubscription $s): string => $s->user?->organization?->name ?? '')
            ->addColumn('plan_name', static fn (UserSubscription $s): string => $s->plan?->name ?? '—')
            ->addColumn('plan_is_custom', static fn (UserSubscription $s): bool => (bool) ($s->plan?->is_custom ?? false))
            ->addColumn('plan_price', static fn (UserSubscription $s): string => (string) ($s->plan?->price ?? '0.00'))
            ->addColumn('plan_one_time_price', static fn (UserSubscription $s): ?string => $s->plan?->one_time_price !== null ? (string) $s->plan->one_time_price : null)
            ->addColumn('plan_currency', static fn (UserSubscription $s): string => $s->plan?->currency ?? 'INR')
            ->addColumn('plan_cycle', static fn (UserSubscription $s): string => $s->plan?->billing_cycle ?? '')
            ->addColumn('status_value', static fn (UserSubscription $s): string => $s->status?->value ?? (string) $s->status)
            ->addColumn('provider_value', static fn (UserSubscription $s): string => $s->payment_provider?->value ?? (string) $s->payment_provider)
            ->addColumn('payment_type_value', static fn (UserSubscription $s): string => $s->payment_type?->value ?? (string) $s->payment_type)
            ->filterColumn('user_name', static function (Builder $q, string $keyword): void {
                $q->whereHas('user', static fn (Builder $u) => $u
                    ->where('name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%")
                    ->orWhereHas('organization', static fn (Builder $o) => $o->where('name', 'like', "%{$keyword}%")));
            })
            ->filterColumn('plan_name', static function (Builder $q, string $keyword): void {
                $q->whereHas('plan', static fn (Builder $p) => $p
                    ->where('name', 'like', "%{$keyword}%")
                    ->orWhere('slug', 'like', "%{$keyword}%"));
            })
            ->toJson();
    }

    public function updateStatus(AdminUpdateSubscriptionStatusRequest $request, int $subscription): RedirectResponse|JsonResponse
    {
        $dto = AdminUpdateSubscriptionStatusDTO::fromRequest($request->validated());

        try {
            $updated = $this->service->updateStatus($subscription, $dto, (int) $request->user()->id);
        } catch (UserSubscriptionException $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getCode() ?: 404);
            }

            return back()->with('error', $e->getMessage());
        }

        $statusLabel = ucfirst($dto->status->value);
        $message     = "Subscription #{$updated->id} status updated to {$statusLabel}.";

        if ($request->expectsJson()) {
            return response()->json([
                'success'      => true,
                'message'      => $message,
                'data'         => (new AdminUserSubscriptionResource($updated))->resolve($request),
                'statusCounts' => $this->service->getStatusCounts(),
                'paidSummary'  => $this->service->getPaidSummary(),
            ]);
        }

        return back()->with('success', $message);
    }

    public function usersSearch(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        $users = $this->service->searchUsers($query !== '' ? $query : null);

        return response()->json([
            'data' => $users->map(static fn (User $u): array => [
                'id'                => (int) $u->id,
                'name'              => $u->name,
                'email'             => $u->email,
                'organization_name' => $u->organization?->name,
                'roles'             => $u->roles->pluck('name')->values()->all(),
            ])->values()->all(),
        ]);
    }

    public function store(AdminAssignSubscriptionRequest $request): RedirectResponse|JsonResponse
    {
        $dto          = AdminAssignSubscriptionDTO::fromRequest($request->validated());
        $subscription = $this->service->assignSubscription($dto, (int) $request->user()->id);

        $planName = $subscription->plan?->name ?? 'Subscription Plan';
        $userName = $subscription->user?->name ?? 'user';
        $message  = "Assigned '{$planName}' to {$userName} successfully.";

        if ($request->expectsJson()) {
            return response()->json([
                'success'      => true,
                'message'      => $message,
                'data'         => (new AdminUserSubscriptionResource($subscription))->resolve($request),
                'statusCounts' => $this->service->getStatusCounts(),
                'paidSummary'  => $this->service->getPaidSummary(),
            ], 201);
        }

        return back()->with('success', $message);
    }
}

