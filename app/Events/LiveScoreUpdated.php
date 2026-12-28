<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LiveScoreUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    private const MAX_INLINE_BYTES = 8500;

    /**
     * @param array<string, mixed>|null $matchPayload
     */
    public function __construct(
        public readonly int $tournamentId,
        public readonly int $stageId,
        public readonly int $roundId,
        public readonly int $groupId,
        public readonly int $matchId,
        public readonly string $action = 'updated',
        public readonly ?array $matchPayload = null,
        public readonly ?int $scrimSeriesId = null,
        public readonly int $scrimSessionId = 0,
        public readonly int $liveVersion = 0,
        public readonly string $matchStatus = '',
    ) {}

    /** @return array<int, Channel> */
    public function broadcastOn(): array
    {
        if ($this->scrimSeriesId !== null) {
            return [
                new Channel("obs.scrim.{$this->scrimSeriesId}"),
            ];
        }

        return [
            new Channel("obs.tournament.{$this->tournamentId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'live-score.updated';
    }

    /**
     * Include recalculated match standings directly inside the Pusher event when safely below Pusher's 10KB cap.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $payload = [
            'tournament_id'    => $this->tournamentId,
            'stage_id'         => $this->stageId,
            'round_id'         => $this->roundId,
            'group_id'         => $this->groupId,
            'scrim_series_id'  => $this->scrimSeriesId,
            'scrim_session_id' => $this->scrimSessionId,
            'match_id'         => $this->matchId,
            'action'           => $this->action,
            'live_version'     => $this->liveVersion,
            'match_status'     => $this->matchStatus,
            'updated_at'       => now()->toISOString(),
        ];

        if ($this->matchPayload !== null) {
            $withInline = $payload + ['match_payload' => $this->matchPayload];
            $encoded    = json_encode($withInline);
            if ($encoded !== false && strlen($encoded) <= self::MAX_INLINE_BYTES) {
                return $withInline;
            }
        }

        return $payload;
    }
}
