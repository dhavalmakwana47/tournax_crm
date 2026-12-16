<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Player\PlayerCalendarService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlayerCalendarController extends Controller
{
    public function __construct(
        private readonly PlayerCalendarService $calendarService,
    ) {}

    public function __invoke(Request $request): Response
    {
        $selectedDate = trim((string) $request->query('date', ''));
        $month = trim((string) $request->query('month', ''));
        $isValidDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate) === 1;
        $isValidMonth = preg_match('/^\d{4}-\d{2}$/', $month) === 1;
        $tbdPage = max(1, (int) $request->query('tbd_page', 1));

        $focus = $isValidDate
            ? $selectedDate
            : ($isValidMonth ? $month.'-01' : null);

        return Inertia::render('Player/Calendar', [
            'calendar' => $this->calendarService->buildCalendar(
                (int) $request->user()->id,
                $focus,
                $tbdPage,
            ),
            'initialDate' => $isValidDate ? $selectedDate : null,
            'filters' => [
                'date' => $isValidDate ? $selectedDate : null,
                'month' => $isValidMonth ? $month : ($isValidDate ? substr($selectedDate, 0, 7) : null),
                'tbd_page' => $tbdPage,
            ],
        ]);
    }
}
