<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\DTOs\Player\SubmitMatchProofDTO;
use App\DTOs\Tournament\ReviewMatchSubmissionDTO;
use App\DTOs\Tournament\ScanMatchSubmissionOcrDTO;
use App\Enums\GroupStatus;
use App\Enums\MatchStatus;
use App\Enums\MatchSubmissionStatus;
use App\Enums\MatchSubmissionType;
use App\Enums\RoundStatus;
use App\Enums\ScrimSeriesStatus;
use App\Enums\ScrimSessionStatus;
use App\Enums\StageStatus;
use App\Enums\TournamentStatus;
use App\Exceptions\MatchSubmissionException;
use App\Http\Resources\Tournament\MatchResultSubmissionResource;
use App\Models\GameMatch;
use App\Models\MatchResult;
use App\Models\MatchResultSubmission;
use App\Repositories\Contracts\MatchResultSubmissionRepositoryInterface;
use App\Services\Player\PlayerNotificationService;
use BackedEnum;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class MatchResultSubmissionService
{
    public const MAX_IMAGES = 4;
    public const MAX_IMAGE_KB = 500;

    public function __construct(
        private readonly MatchResultSubmissionRepositoryInterface $submissionRepository,
        private readonly MatchResultsOcrService $ocrService,
        private readonly PlayerNotificationService $notificationService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getOrganizerProofListData(int $matchId, int $organizerId): array
    {
        $match = $this->findMatchOrFail($matchId);
        $match->loadMissing([
            'group.round.stage.tournament.game:id,name',
            'scrimSession.series.game:id,name',
            'scrimSession.slotTemplate:id,label,start_time',
        ]);

        $isScrim      = $match->isScrimMatch();
        $group        = $match->group;
        $round        = $group?->round;
        $stage        = $round?->stage;
        $tournament   = $stage?->tournament;
        $scrimSession = $match->scrimSession;
        $scrimSeries  = $scrimSession?->series;

        $ownerId = $isScrim
            ? (int) ($scrimSeries?->created_by ?? 0)
            : (int) ($tournament?->created_by ?? 0);

        if ($ownerId !== $organizerId) {
            throw new MatchSubmissionException('Unauthorized access to this match.', 403);
        }

        $submissions    = $this->submissionRepository->getForMatch($match->id);
        $slotByTeamId   = $match->teams->pluck('pivot.slot', 'id');
        $resultByTeamId = $match->results->keyBy('team_id');

        $formattedSubmissions = $submissions->map(function (MatchResultSubmission $row) use ($slotByTeamId, $resultByTeamId): array {
            $base = (new MatchResultSubmissionResource($row))->resolve();
            /** @var MatchResult|null $recorded */
            $recorded = $resultByTeamId->get((int) $row->team_id);

            $base['team_slot'] = $slotByTeamId->has((int) $row->team_id)
                ? (int) $slotByTeamId->get((int) $row->team_id)
                : null;
            $base['recorded_result'] = $recorded ? [
                'rank'         => (int) $recorded->rank,
                'kills'        => (int) ($recorded->kills ?? $recorded->finishes ?? 0),
                'total_points' => (int) $recorded->total_points,
            ] : null;

            return $base;
        })->values()->all();

        $pendingCount  = $submissions->where('status', MatchSubmissionStatus::Pending)->count();
        $disputesCount = $submissions->where('type', MatchSubmissionType::Dispute)->count();
        $approvedCount = $submissions->where('status', MatchSubmissionStatus::Approved)->count();
        $rejectedCount = $submissions->where('status', MatchSubmissionStatus::Rejected)->count();

        $slotLabel = $scrimSession?->slotTemplate?->displayLabel()
            ?? (\App\Support\TimeDisplay::time($scrimSession?->starts_at) ?? 'Scrim Slot');
        $dateString = $scrimSession?->session_date?->toDateString();

        $backUrl = $isScrim && $scrimSeries !== null
            ? route('organizer.scrims.show', array_filter([
                'scrim' => $scrimSeries->id,
                'date'  => $dateString,
                'tab'   => 'matches',
            ]))
            : route('organizer.tournaments.show', [
                'tournament' => $tournament?->id,
                'tab'        => 'matches',
            ]);

        $scoreboardUrl = $isScrim && $scrimSeries !== null
            ? route('organizer.scrims.show', array_filter([
                'scrim'         => $scrimSeries->id,
                'date'          => $dateString,
                'tab'           => 'matches',
                'results_match' => $match->id,
            ]))
            : route('organizer.tournaments.show', [
                'tournament'    => $tournament?->id,
                'tab'           => 'matches',
                'results_match' => $match->id,
            ]);

        return [
            'is_scrim'       => $isScrim,
            'back_url'       => $backUrl,
            'scoreboard_url' => $scoreboardUrl,
            'tournament'     => $isScrim ? [
                'id'   => $scrimSeries?->id,
                'name' => $scrimSeries?->name ?? 'Scrim Series',
                'slug' => $scrimSeries?->slug,
                'game' => $scrimSeries?->game?->name,
            ] : [
                'id'   => $tournament?->id,
                'name' => $tournament?->name ?? 'Tournament',
                'slug' => $tournament?->slug,
                'game' => $tournament?->game?->name,
            ],
            'hierarchy' => $isScrim ? [
                'stage' => 'Scrim Series',
                'round' => $scrimSession?->session_date?->format('M d, Y') ?? 'Session',
                'group' => $slotLabel,
            ] : [
                'stage' => $stage?->name ?? 'Stage',
                'round' => $round?->name ?? 'Round',
                'group' => $group?->name ?? 'Lobby',
            ],
            'match' => [
                'id'           => $match->id,
                'match_number' => $match->match_number,
                'name'         => $match->name ?: 'Match #'.($match->match_number ?? $match->id),
                'map'          => $match->map ?: 'TBD',
                'status'       => $this->enumValue($match->status) ?? MatchStatus::Scheduled->value,
                'scheduled_at' => \App\Support\TimeDisplay::dateTime($match->scheduled_at),
            ],
            'summary' => [
                'total'    => $submissions->count(),
                'pending'  => $pendingCount,
                'disputes' => $disputesCount,
                'approved' => $approvedCount,
                'rejected' => $rejectedCount,
            ],
            'submissions' => $formattedSubmissions,
        ];
    }

    public function submitProof(int $userId, SubmitMatchProofDTO $dto): MatchResultSubmission
    {
        $match = $this->findMatchOrFail($dto->matchId);

        if (! $this->submissionRepository->teamIsAssignedToMatch($match, $dto->teamId)) {
            throw new MatchSubmissionException('Selected squad is not slotted in this match.', 403);
        }

        $tournament = $match->group?->round?->stage?->tournament;
        if (! $this->submissionRepository->userCanSubmitForTeam($userId, $dto->teamId, $tournament?->id)) {
            throw new MatchSubmissionException('You are not authorized to submit match proof for this squad.', 403);
        }

        $lockReason = $this->resolveProofLockReason($match);
        if ($lockReason !== null) {
            throw new MatchSubmissionException($lockReason, 422);
        }

        if ($dto->type === MatchSubmissionType::Dispute) {
            $pendingDisputes = $this->submissionRepository->countPendingDisputesForTeamInMatch($match->id, $dto->teamId);
            if ($pendingDisputes > 0) {
                throw new MatchSubmissionException(
                    'Your squad already has a pending score dispute for this match. Please wait for organizer review.',
                    422,
                );
            }
        }

        if ($dto->images === [] || count($dto->images) > self::MAX_IMAGES) {
            throw new MatchSubmissionException('Upload between 1 and '.self::MAX_IMAGES.' screenshots (max '.self::MAX_IMAGE_KB.' KB each).', 422);
        }

        $storedPaths = $this->storeProofImages($match->id, $dto->teamId, $dto->images);

        try {
            return $this->submissionRepository->create([
                'match_id'      => $match->id,
                'team_id'       => $dto->teamId,
                'submitted_by'  => $userId,
                'type'          => $dto->type->value,
                'status'        => MatchSubmissionStatus::Pending->value,
                'claimed_rank'  => $dto->claimedRank,
                'claimed_kills' => $dto->claimedKills,
                'reason'        => $dto->reason,
                'image_paths'   => $storedPaths,
            ]);
        } catch (Throwable $e) {
            Storage::disk('public')->delete($storedPaths);
            throw $e;
        }
    }

    public function reviewSubmission(ReviewMatchSubmissionDTO $dto): MatchResultSubmission
    {
        $submission = $this->findSubmissionOrFail($dto->submissionId);
        $this->assertOrganizerOwnership($submission, $dto->reviewerId);

        $updated = $this->submissionRepository->update($submission, [
            'status'         => $dto->status->value,
            'reviewed_by'    => $dto->reviewerId,
            'reviewed_at'    => Carbon::now(),
            'organizer_note' => $dto->organizerNote,
        ]);

        $this->notificationService->notifyMatchSubmissionReviewed($updated);

        return $updated;
    }

    /**
     * @return array<string, mixed>
     */
    public function scanSubmissionWithOcr(ScanMatchSubmissionOcrDTO $dto): array
    {
        $submission = $this->findSubmissionOrFail($dto->submissionId);
        $this->assertOrganizerOwnership($submission, $dto->organizerId);

        $disk  = Storage::disk('public');
        $paths = is_array($submission->image_paths) ? $submission->image_paths : [];

        $absolutePaths = [];
        foreach ($paths as $relativePath) {
            if (! is_string($relativePath) || $relativePath === '') {
                continue;
            }
            $fullPath = $disk->path($relativePath);
            if (is_file($fullPath)) {
                $absolutePaths[] = $fullPath;
            }
        }

        if ($absolutePaths === []) {
            throw new MatchSubmissionException('No readable screenshot files were found for this submission.', 422);
        }

        return $this->ocrService->parseFromPaths(
            matchId:      (int) $submission->match_id,
            organizerId:  $dto->organizerId,
            imagePaths:   $absolutePaths,
            startingRank: $dto->startingRank,
            driverType:   $dto->driver,
        );
    }

    public function resolveProofLockReason(GameMatch $match): ?string
    {
        $status     = $this->enumValue($match->status);
        $group      = $match->group;
        $round      = $group?->round;
        $stage      = $round?->stage;
        $tournament = $stage?->tournament;

        if ($status === MatchStatus::Cancelled->value) {
            return 'This match was cancelled.';
        }

        if ($match->isScrimMatch()) {
            $session = $match->scrimSession;
            $series  = $session?->series;

            if ($this->enumValue($series?->status) === ScrimSeriesStatus::Closed->value) {
                return 'Scrim series is closed and locked.';
            }

            if (in_array($this->enumValue($session?->status), [
                ScrimSessionStatus::Completed->value,
                ScrimSessionStatus::Cancelled->value,
            ], true)) {
                return 'Scrim slot standings are finalized and locked.';
            }

            if ($status === MatchStatus::Scheduled->value && $match->scheduled_at !== null && $match->scheduled_at->isFuture()) {
                return 'Scoreboard proof upload opens once the match starts or finishes.';
            }

            return null;
        }

        if ($this->enumValue($tournament?->status) === TournamentStatus::Completed->value) {
            return 'Tournament standings are finalized and locked.';
        }

        if ($this->enumValue($stage?->status) === StageStatus::Completed->value) {
            return 'Stage standings are finalized and locked.';
        }

        if ($this->enumValue($round?->status) === RoundStatus::Completed->value) {
            return 'Round standings are finalized and locked.';
        }

        if ($this->enumValue($group?->status) === GroupStatus::Completed->value) {
            return 'Lobby group standings are finalized and locked.';
        }

        if ($status === MatchStatus::Scheduled->value && $match->scheduled_at !== null && $match->scheduled_at->isFuture()) {
            return 'Scoreboard proof upload opens once the match starts or finishes.';
        }

        return null;
    }

    private function findMatchOrFail(int $matchId): GameMatch
    {
        try {
            return $this->submissionRepository->findMatchForSubmission($matchId);
        } catch (ModelNotFoundException) {
            throw new MatchSubmissionException('Match not found.', 404);
        }
    }

    private function findSubmissionOrFail(int $submissionId): MatchResultSubmission
    {
        try {
            return $this->submissionRepository->findByIdWithRelations($submissionId);
        } catch (ModelNotFoundException) {
            throw new MatchSubmissionException('Match submission not found.', 404);
        }
    }

    private function assertOrganizerOwnership(MatchResultSubmission $submission, int $organizerId): void
    {
        $match = $submission->match;
        $ownerId = $match?->isScrimMatch()
            ? (int) ($match->scrimSession?->series?->created_by ?? 0)
            : (int) ($match?->group?->round?->stage?->tournament?->created_by ?? 0);

        if ($ownerId !== $organizerId) {
            throw new MatchSubmissionException('Unauthorized access to this submission.', 403);
        }
    }

    /**
     * @param  list<UploadedFile>  $images
     * @return list<string>
     */
    private function storeProofImages(int $matchId, int $teamId, array $images): array
    {
        $disk        = Storage::disk('public');
        $directory   = "match-proofs/match-{$matchId}/team-{$teamId}";
        $storedPaths = [];

        foreach ($images as $image) {
            $extension = strtolower($image->getClientOriginalExtension() ?: $image->extension() ?: 'png');
            $safeExt   = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) ? $extension : 'png';
            $filename  = Str::uuid()->toString().'.'.$safeExt;

            $path = $disk->putFileAs($directory, $image, $filename);
            if (! is_string($path) || $path === '') {
                Storage::disk('public')->delete($storedPaths);
                throw new MatchSubmissionException('Unable to store uploaded screenshot file.', 500);
            }

            $storedPaths[] = $path;
        }

        return $storedPaths;
    }

    private function enumValue(mixed $value): ?string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return is_string($value) ? $value : null;
    }
}

