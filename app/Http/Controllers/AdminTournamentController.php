<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\AdminTournamentFilterDTO;
use App\DTOs\AdminUpdateTournamentStatusDTO;
use App\Exceptions\IncompleteChildrenException;
use App\Exceptions\TournamentException;
use App\Http\Requests\Admin\AdminTournamentFilterRequest;
use App\Http\Requests\Admin\AdminUpdateTournamentStatusRequest;
use App\Http\Resources\Admin\AdminTournamentResource;
use App\Models\Tournament;
use App\Services\Admin\AdminTournamentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminTournamentController extends Controller
{
    public function __construct(
        private readonly AdminTournamentService $service,
    ) {}

    public function index(): View
    {
        return view('admin.tournaments.index', $this->service->getIndexPayload());
    }

    public function datatable(AdminTournamentFilterRequest $request): JsonResponse
    {
        $dto   = AdminTournamentFilterDTO::fromRequest($request->validated());
        $query = $this->service->getDatatableQuery($dto);

        return datatables()->eloquent($query)
            ->addColumn('game_name', static fn (Tournament $t): string => $t->game?->name ?? '—')
            ->addColumn('organizer_name', static fn (Tournament $t): string => $t->creator?->name ?? 'Unknown')
            ->addColumn('organizer_email', static fn (Tournament $t): string => $t->creator?->email ?? '')
            ->addColumn('organization_name', static fn (Tournament $t): string => $t->creator?->organization?->name ?? '')
            ->addColumn('status_value', static fn (Tournament $t): string => $t->status?->value ?? (string) $t->status)
            ->addColumn('mode_value', static fn (Tournament $t): string => $t->mode?->value ?? (string) $t->mode)
            ->addColumn('public_url', static fn (Tournament $t): string => route('tournaments.show', ['slug' => $t->slug]))
            ->addColumn('actions', static fn (Tournament $t): int => (int) $t->id)
            ->toJson();
    }

    public function updateStatus(AdminUpdateTournamentStatusRequest $request, int $tournament): RedirectResponse|JsonResponse
    {
        $dto = AdminUpdateTournamentStatusDTO::fromRequest($request->validated());

        try {
            $updated = $this->service->updateStatus($tournament, $dto, (int) $request->user()->id);
        } catch (IncompleteChildrenException $e) {
            return $this->errorResponse($request, $e->getMessage(), 422);
        } catch (TournamentException $e) {
            return $this->errorResponse($request, $e->getMessage(), $e->getCode() ?: 404);
        }

        $statusLabel = ucfirst($dto->status->value);
        $message     = "Tournament '{$updated->name}' status updated to {$statusLabel}.";

        if ($request->expectsJson()) {
            return response()->json([
                'success'      => true,
                'message'      => $message,
                'data'         => (new AdminTournamentResource($updated))->resolve($request),
                'statusCounts' => $this->service->getStatusCounts(),
            ]);
        }

        return back()->with('success', $message);
    }

    public function destroy(Request $request, int $tournament): RedirectResponse|JsonResponse
    {
        try {
            $name = $this->service->deleteTournament($tournament, (int) $request->user()->id);
        } catch (TournamentException $e) {
            return $this->errorResponse($request, $e->getMessage(), $e->getCode() ?: 500);
        }

        $message = "Tournament '{$name}' deleted successfully.";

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
