<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Admin\UpdateAiSettingsDTO;
use App\Enums\AiFeature;
use App\Http\Requests\Admin\UpdateAiSettingsRequest;
use App\Models\OcrUsageLog;
use App\Services\Admin\AiUsageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAiUsageController extends Controller
{
    public function __construct(
        private readonly AiUsageService $aiUsageService,
    ) {}

    public function index(): View
    {
        return view('admin.ai-usage.index', $this->aiUsageService->getAdminOverview());
    }

    public function datatable(Request $request): JsonResponse
    {
        $driver = is_string($request->query('driver')) ? trim($request->query('driver')) : null;
        $status = is_string($request->query('status')) ? trim($request->query('status')) : null;

        $query = $this->aiUsageService->getDatatableQuery($driver, $status);

        return datatables()->eloquent($query)
            ->addColumn('organizer_name', static fn (OcrUsageLog $log): string => $log->user?->name ?? 'Unknown')
            ->addColumn('organizer_email', static fn (OcrUsageLog $log): string => $log->user?->email ?? '')
            ->addColumn('organization_name', static fn (OcrUsageLog $log): string => $log->user?->organization?->name ?? '')
            ->addColumn('match_label', static fn (OcrUsageLog $log): string => $log->match
                ? ($log->match->name ?: "Match #{$log->match->match_number}")." (#{$log->match->id})"
                : ($log->match_id ? "Match #{$log->match_id}" : '—'))
            ->addColumn('driver_value', static fn (OcrUsageLog $log): string => $log->driver?->value ?? (string) $log->driver)
            ->addColumn('feature', static fn (OcrUsageLog $log): string => $log->feature instanceof AiFeature ? $log->feature->value : AiFeature::Ocr->value)
            ->addColumn('key_source', static fn (OcrUsageLog $log): string => (string) ($log->key_source ?: 'system'))
            ->addColumn('status_value', static fn (OcrUsageLog $log): string => $log->status?->value ?? (string) $log->status)
            ->addColumn('status_label', static fn (OcrUsageLog $log): string => $log->status?->label() ?? ucfirst((string) $log->status))
            ->addColumn('created_label', static fn (OcrUsageLog $log): string => $log->created_at?->format('d M Y, H:i') ?? '—')
            ->filterColumn('organizer_name', static function (Builder $q, string $keyword): void {
                $q->whereHas('user', static fn (Builder $u) => $u
                    ->where('name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%")
                    ->orWhereHas('organization', static fn (Builder $o) => $o->where('name', 'like', "%{$keyword}%")));
            })
            ->toJson();
    }

    public function updateSettings(UpdateAiSettingsRequest $request): RedirectResponse
    {
        $dto = UpdateAiSettingsDTO::fromRequest($request->validated());
        $this->aiUsageService->updateSettings($dto, (int) $request->user()->id);

        return back()->with('success', 'AI OCR usage limits and status saved successfully.');
    }
}
