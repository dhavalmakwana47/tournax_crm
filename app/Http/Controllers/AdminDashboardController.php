<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AdminDashboardService;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly AdminDashboardService $dashboardService,
    ) {}

    public function __invoke(): View
    {
        return view('dashboard', [
            'analytics' => $this->dashboardService->getOverview(),
        ]);
    }
}

