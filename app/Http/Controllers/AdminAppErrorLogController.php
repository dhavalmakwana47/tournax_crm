<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Admin\AppErrorLogFilterDTO;
use App\Exceptions\AppErrorLogNotFoundException;
use App\Http\Requests\Admin\BulkDeleteAppErrorLogsRequest;
use App\Http\Requests\Admin\FilterAppErrorLogsRequest;
use App\Models\AppErrorLog;
use App\Services\Admin\AppErrorLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminAppErrorLogController extends Controller
{
    public function __construct(
        private readonly AppErrorLogService $service,
    ) {}

    public function index(): View
    {
        return view('admin.app-logs.index', $this->service->getOverview());
    }

    public function datatable(FilterAppErrorLogsRequest $request): JsonResponse
    {
        $filters = AppErrorLogFilterDTO::fromArray($request->validated());
        $query   = $this->service->getDatatableQuery($filters);

        return datatables()->eloquent($query)
            ->addColumn('user_display', static fn (AppErrorLog $log): string => $log->user?->name ?? 'Guest / Unknown')
            ->addColumn('email_display', static fn (AppErrorLog $log): string => $log->user_email ?: ($log->user?->email ?? '—'))
            ->addColumn('message_preview', static fn (AppErrorLog $log): string => Str::limit($log->error_message, 120))
            ->addColumn('has_stack', static fn (AppErrorLog $log): bool => trim((string) $log->stack_trace) !== '')
            ->addColumn('created_label', static fn (AppErrorLog $log): string => $log->created_at?->format('d M Y, H:i:s') ?? '—')
            ->toJson();
    }

    public function show(int $appErrorLog): JsonResponse
    {
        try {
            $log = $this->service->findOrFail($appErrorLog);
        } catch (AppErrorLogNotFoundException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'id'            => $log->id,
                'user_id'       => $log->user_id,
                'user_name'     => $log->user?->name ?? 'Guest / Unknown',
                'user_email'    => $log->user_email ?: ($log->user?->email ?? '—'),
                'platform'      => $log->platform ?: '—',
                'app_version'   => $log->app_version ?: '—',
                'device'        => $log->device ?: '—',
                'url_or_route'  => $log->url_or_route ?: '—',
                'error_message' => $log->error_message,
                'stack_trace'   => $log->stack_trace,
                'created_label' => $log->created_at?->format('d M Y, H:i:s') ?? '—',
            ],
        ]);
    }

    public function destroy(int $appErrorLog): JsonResponse
    {
        try {
            $this->service->deleteLog($appErrorLog);
        } catch (AppErrorLogNotFoundException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'App error log deleted successfully.',
            'metrics' => $this->service->getOverview()['metrics'],
        ]);
    }

    public function bulkDestroy(BulkDeleteAppErrorLogsRequest $request): JsonResponse
    {
        $deleted = $this->service->deleteMany($request->validated('ids'));

        return response()->json([
            'success' => true,
            'deleted' => $deleted,
            'message' => "{$deleted} app error log(s) deleted successfully.",
            'metrics' => $this->service->getOverview()['metrics'],
        ]);
    }

    public function clear(FilterAppErrorLogsRequest $request): JsonResponse
    {
        $filters = AppErrorLogFilterDTO::fromArray($request->validated());
        $deleted = $this->service->clearLogs($filters);

        $scope = $filters->hasFilters() ? 'matching' : 'all';

        return response()->json([
            'success' => true,
            'deleted' => $deleted,
            'message' => "Cleared {$deleted} {$scope} app error log(s).",
            'metrics' => $this->service->getOverview()['metrics'],
        ]);
    }
}

