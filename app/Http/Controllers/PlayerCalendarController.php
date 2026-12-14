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
        $isValidDate  = preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate) === 1;

        return Inertia::render('Player/Calendar', [
            'calendar'    => $this->calendarService->buildCalendar((int) $request->user()->id),
            'initialDate' => $isValidDate ? $selectedDate : null,
        ]);
    }
}

