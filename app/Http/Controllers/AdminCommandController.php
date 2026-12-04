<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Admin\RunAdminCommandDTO;
use App\Http\Requests\Admin\RunAdminCommandRequest;
use App\Services\AdminCommandService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminCommandController extends Controller
{
    public function __construct(
        private readonly AdminCommandService $adminCommandService,
    ) {}

    public function index(): View
    {
        return view('commands.index', [
            'commandGroups' => $this->adminCommandService->availableCommands(),
            'seederClasses' => $this->adminCommandService->availableSeeders(),
            'cacheStatus'   => $this->adminCommandService->cacheStatus(),
            'commandResult' => session('command_result'),
        ]);
    }

    public function execute(RunAdminCommandRequest $request): RedirectResponse
    {
        $dto = RunAdminCommandDTO::fromArray($request->validated());
        $result = $this->adminCommandService->execute($dto, $request->user());

        $flashType = $result->succeeded ? 'success' : 'error';
        $flashMessage = $result->succeeded
            ? "{$result->command->label()} completed successfully ({$result->durationMs} ms)."
            : "{$result->command->label()} failed with exit code {$result->exitCode}. See console output below.";

        return redirect()
            ->route('commands.index')
            ->with($flashType, $flashMessage)
            ->with('command_result', $result->toArray());
    }
}

