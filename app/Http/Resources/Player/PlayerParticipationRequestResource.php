<?php

declare(strict_types=1);

namespace App\Http\Resources\Player;

use App\Enums\ParticipationRequestStatusEnum;
use App\Models\TournamentParticipationRequest;
use App\Services\TournamentRegistrationService;
use BackedEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TournamentParticipationRequest
 */
class PlayerParticipationRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var TournamentParticipationRequest $application */
        $application = $this->resource;
        $tournament = $application->tournament;
        $statusValue = $this->enumValue($application->status) ?? ParticipationRequestStatusEnum::Pending->value;
        $players = $this->normalizePlayers((array) $application->players);
        $registrationOpen = $tournament !== null
            ? app(TournamentRegistrationService::class)->evaluateState($tournament)->isOpen()
            : false;

        return [
            'id' => $application->id,
            'reference_code' => $application->reference_code ?: ('REQ-'.$application->id),
            'team_name' => $application->team_name,
            'short_name' => $application->short_name,
            'country' => $application->country,
            'captain_name' => $application->captain_name,
            'captain_email' => $application->captain_email,
            'players' => $players,
            'player_count' => count($players),
            'status' => $statusValue,
            'status_label' => $this->statusLabel($statusValue),
            'rejection_reason' => $application->rejection_reason,
            'reviewed_at' => $application->reviewed_at?->toISOString(),
            'submitted_at' => $application->created_at?->toISOString(),
            'is_registration_open' => $registrationOpen,
            'approved_team' => $application->approvedTeam ? [
                'id' => $application->approvedTeam->id,
                'name' => $application->approvedTeam->name,
                'short_name' => $application->approvedTeam->short_name,
            ] : null,
            'tournament' => $tournament ? [
                'id' => $tournament->id,
                'name' => $tournament->name,
                'slug' => $tournament->slug,
                'game' => $tournament->game?->name,
                'mode' => $this->enumValue($tournament->mode),
                'status' => $this->enumValue($tournament->status),
            ] : null,
        ];
    }

    /**
     * @param  array<int, mixed>  $rawPlayers
     * @return list<array{name: string, game_uid: ?string, role: string}>
     */
    private function normalizePlayers(array $rawPlayers): array
    {
        $normalized = [];

        foreach ($rawPlayers as $player) {
            if (! is_array($player)) {
                continue;
            }

            $name = trim((string) ($player['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $gameUid = trim((string) ($player['game_uid'] ?? ''));

            $normalized[] = [
                'name' => $name,
                'game_uid' => $gameUid !== '' ? $gameUid : null,
                'role' => strtolower(trim((string) ($player['role'] ?? 'player'))),
            ];
        }

        return $normalized;
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            ParticipationRequestStatusEnum::Approved->value => 'Accepted & Enrolled',
            ParticipationRequestStatusEnum::Rejected->value => 'Rejected',
            default => 'Pending Review',
        };
    }

    private function enumValue(mixed $value): ?string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return is_string($value) ? $value : null;
    }
}
