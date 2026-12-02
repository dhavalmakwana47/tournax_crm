<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Player\TournamentCheckInDTO;
use App\Exceptions\PlayerCheckInException;
use App\Http\Requests\Player\TournamentCheckInRequest;
use App\Services\Player\PlayerCheckInService;
use Illuminate\Http\RedirectResponse;

class PlayerCheckInController extends Controller
{
    public function __construct(
        private readonly PlayerCheckInService $checkInService,
    ) {}

    public function __invoke(TournamentCheckInRequest $request): RedirectResponse
    {
        $dto = TournamentCheckInDTO::fromArray($request->validated());

        try {
            $entry = $this->checkInService->checkIn((int) $request->user()->id, $dto);
        } catch (PlayerCheckInException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $teamName = $entry->team?->name ?? 'Your squad';

        return back()->with('success', "{$teamName} is checked in! Match Room credentials will unlock once published.");
    }
}

