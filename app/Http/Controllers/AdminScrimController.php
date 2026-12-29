<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Admin\AdminScrimFilterDTO;
use App\DTOs\Admin\AdminUpdateScrimStatusDTO;
use App\Exceptions\ScrimException;
use App\Http\Requests\Admin\AdminScrimFilterRequest;
use App\Http\Requests\Admin\AdminUpdateScrimStatusRequest;
use App\Models\ScrimSeries;
use App\Services\Admin\AdminScrimService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminScrimController extends Controller
{
    public function __construct(
        private readonly AdminScrimService $service,
    ) {}

    public function index(): View
    {
        return view('admin.scrims.index', $this->service->getIndexPayload());
    }

    public function datatable(AdminScrimFilterRequest $request): JsonResponse
    {
        $dto   = AdminScrimFilterDTO::fromRequest($request->validated());
        $query = $this->service->getDatatableQuery($dto);

        return datatables()->eloquent($query)
            ->addColumn('game_name', static fn (ScrimSeries $s): string => $s->game?->name ?? '—')
            ->addColumn('organizer_name', static fn (ScrimSeries $s): string => $s->creator?->name ?? 'Unknown')
            ->addColumn('organizer_email', static fn (ScrimSeries $s): string => $s->creator?->email ?? '')
            ->addColumn('organization_name', static fn (ScrimSeries $s): string => $s->creator?->organization?->name ?? '')
            ->addColumn('status_value', static fn (ScrimSeries $s): string => $s->status?->value ?? (string) $s->status)
            ->addColumn('mode_value', static fn (ScrimSeries $s): string => $s->mode?->value ?? (string) $s->mode)
            ->addColumn('public_url', static fn (ScrimSeries $s): string => route('scrims.show', ['slug' => $s->slug]))
            ->addColumn('actions', static fn (ScrimSeries $s): int => (int) $s->id)
            ->toJson();
    }

    public function updateStatus(AdminUpdateScrimStatusRequest $request, int $scrim): RedirectResponse|JsonResponse
    {
        $dto = AdminUpdateScrimStatusDTO::fromRequest($request->validated());

        try {
            $updated = $this->service->updateStatus($scrim, $dto, (int) $request->user()->id);
        } catch (ScrimException $e) {
            return $this->errorResponse($request, $e->getMessage(), $e->getStatusCode());
        }

        $statusLabel = ucfirst($dto->status->value);
        $message     = "Scrim series '{$updated->name}' status updated to {$statusLabel}.";

        if ($request->expectsJson()) {
            return response()->json([
                'success'      => true,
                'message'      => $message,
                'status'       => $updated->status?->value ?? $dto->status->value,
                'statusCounts' => $this->service->getStatusCounts(),
            ]);
        }

        return back()->with('success', $message);
    }

    public function destroy(Request $request, int $scrim): RedirectResponse|JsonResponse
    {
        try {
            $name = $this->service->deleteScrim($scrim, (int) $request->user()->id);
        } catch (ScrimException $e) {
            return $this->errorResponse($request, $e->getMessage(), $e->getStatusCode());
        }

        $message = "Scrim series '{$name}' deleted successfully.";

        if ($request->expectsJson()) {
            return response()->json([
                'success'      => true,
                'message'      => $message,
                'statusCounts' => $this->service->getStatusCounts(),
            ]);
        }

        return back()->with('success', $message);
    }

    private function errorResponse(Request $request, string $message, int $code): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], $code >= 400 ? $code : 422);
        }

        return back()->with('error', $message);
    }
}

