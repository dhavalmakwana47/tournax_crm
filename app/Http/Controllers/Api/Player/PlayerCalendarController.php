<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Player;

use App\Http\Controllers\Controller;
use App\Services\Player\PlayerCalendarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlayerCalendarController extends Controller
{
    public function __construct(
        private readonly PlayerCalendarService $calendarService,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $selectedDate = trim((string) $request->input('date', ''));
        $month = trim((string) $request->input('month', ''));
        $isValidDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate) === 1;
        $isValidMonth = preg_match('/^\d{4}-\d{2}$/', $month) === 1;
        $tbdPage = max(1, (int) $request->input('tbd_page', 1));

        $focus = $isValidDate
            ? $selectedDate
            : ($isValidMonth ? $month.'-01' : null);

        $calendar = $this->calendarService->buildCalendar(
            (int) $request->user()->id,
            $focus,
            $tbdPage,
        );

        return response()->json([
            'success' => true,
            'data' => $calendar,
        ]);
    }
}
