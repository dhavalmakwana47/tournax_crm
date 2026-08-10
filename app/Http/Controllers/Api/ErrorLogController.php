<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ErrorLogController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'error_message' => ['required', 'string'],
            'stack_trace'   => ['nullable', 'string'],
            'platform'      => ['nullable', 'string'],
            'app_version'   => ['nullable', 'string'],
            'device'        => ['nullable', 'string'],
            'url_or_route'  => ['nullable', 'string'],
            'user_id'       => ['nullable', 'integer'],
            'user_email'    => ['nullable', 'string'],
        ]);

        $user = $request->user();

        // 1. Log to Laravel single log file
        Log::channel('single')->error('FLUTTER APP ERROR: ' . $validated['error_message'], [
            'user_id'     => $user?->id ?? $validated['user_id'] ?? null,
            'user_email'  => $user?->email ?? $validated['user_email'] ?? null,
            'platform'    => $validated['platform'] ?? null,
            'app_version' => $validated['app_version'] ?? null,
            'device'      => $validated['device'] ?? null,
            'route'       => $validated['url_or_route'] ?? null,
            'stack_trace' => $validated['stack_trace'] ?? null,
        ]);

        // 2. Insert into database table app_error_logs
        try {
            DB::table('app_error_logs')->insert([
                'user_id'       => $user?->id ?? $validated['user_id'] ?? null,
                'user_email'    => $user?->email ?? $validated['user_email'] ?? null,
                'error_message' => $validated['error_message'],
                'stack_trace'   => $validated['stack_trace'] ?? null,
                'platform'      => $validated['platform'] ?? null,
                'app_version'   => $validated['app_version'] ?? null,
                'device'        => $validated['device'] ?? null,
                'url_or_route'  => $validated['url_or_route'] ?? null,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        } catch (\Throwable $e) {
            // Ignore DB log insert failures if table not created yet
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Error logged successfully',
        ]);
    }
}
