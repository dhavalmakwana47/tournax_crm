<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MatchStatus;
use App\Enums\MatchSubmissionStatus;
use App\Enums\MatchSubmissionType;
use App\Enums\OcrDriver;
use App\Enums\RoundStatus;
use App\Enums\StageStatus;
use App\Enums\TournamentStatus;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\MatchResultSubmission;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Repositories\Contracts\MatchResultSubmissionRepositoryInterface;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\OcrUsageRepositoryInterface;
use App\Repositories\Contracts\AppSettingRepositoryInterface;
use App\Services\Ocr\Contracts\MatchScoreboardOcrDriverInterface;
use App\Services\Player\PlayerNotificationService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class MatchResultSubmissionTest extends TestCase
{
    public function test_guests_are_redirected_from_submission_and_review_routes(): void
    {
        $this->post('/player/matches/submissions', [])
            ->assertRedirect(route('portal.login'));

        $this->get('/organizer/matches/1/proofs')
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));

        $this->patchJson('/organizer/matches/submissions/1/review', ['status' => 'approved'])
            ->assertStatus(401);

        $this->postJson('/organizer/matches/submissions/1/ocr-parse', ['driver' => 'tesseract'])
            ->assertStatus(401);
    }

    public function test_player_upload_validates_max_4_images_and_500_kb_per_image(): void
    {
        $this->withoutMiddleware([RoleMiddleware::class]);

        $player = new User(['name' => 'Captain', 'email' => 'cap@tournax.gg']);
        $player->id = 55;
        $player->setRelation('roles', new EloquentCollection());

        $fiveImages = [
            UploadedFile::fake()->image('1.png')->size(100),
            UploadedFile::fake()->image('2.png')->size(100),
            UploadedFile::fake()->image('3.png')->size(100),
            UploadedFile::fake()->image('4.png')->size(100),
            UploadedFile::fake()->image('5.png')->size(100),
        ];

        $this->actingAs($player)
            ->postJson('/player/matches/submissions', [
                'match_id' => 10,
                'team_id'  => 20,
                'type'     => 'proof',
                'images'   => $fiveImages,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['images']);

        $oversizedImage = UploadedFile::fake()->image('huge.png')->size(501);

        $this->actingAs($player)
            ->postJson('/player/matches/submissions', [
                'match_id' => 10,
                'team_id'  => 20,
                'type'     => 'proof',
                'images'   => [$oversizedImage],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['images.0']);

        // Dispute requires a reason
        $this->actingAs($player)
            ->postJson('/player/matches/submissions', [
                'match_id' => 10,
                'team_id'  => 20,
                'type'     => 'dispute',
                'images'   => [UploadedFile::fake()->image('ok.png')->size(250)],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['reason']);
    }

    public function test_player_can_upload_proof_and_flag_dispute_before_standings_lock(): void
    {
        $this->withoutMiddleware([RoleMiddleware::class]);
        Storage::fake('public');

        $player = new User(['name' => 'Captain', 'email' => 'cap@tournax.gg']);
        $player->id = 55;
        $player->setRelation('roles', new EloquentCollection());

        $match = $this->buildMatchGraph(
            matchId: 10,
            teamId: 20,
            ownerId: 9,
            matchStatus: MatchStatus::Completed,
            roundStatus: RoundStatus::Active,
        );

        $repo = Mockery::mock(MatchResultSubmissionRepositoryInterface::class);
        $repo->shouldReceive('findMatchForSubmission')->twice()->with(10)->andReturn($match);
        $repo->shouldReceive('teamIsAssignedToMatch')->twice()->with($match, 20)->andReturn(true);
        $repo->shouldReceive('userCanSubmitForTeam')->twice()->with(55, 20, 300)->andReturn(true);
        $repo->shouldReceive('countPendingDisputesForTeamInMatch')->once()->with(10, 20)->andReturn(0);
        $repo->shouldReceive('create')
            ->once()
            ->withArgs(function (array $payload): bool {
                return $payload['match_id'] === 10
                    && $payload['team_id'] === 20
                    && $payload['submitted_by'] === 55
                    && $payload['type'] === 'dispute'
                    && $payload['status'] === 'pending'
                    && $payload['claimed_rank'] === 2
                    && $payload['claimed_kills'] === 12
                    && count($payload['image_paths']) === 4;
            })
            ->andReturnUsing(function (array $payload): MatchResultSubmission {
                $record = new MatchResultSubmission($payload);
                $record->id = 99;
                return $record;
            });

        $this->app->instance(MatchResultSubmissionRepositoryInterface::class, $repo);

        $validImages = [
            UploadedFile::fake()->image('p1.png')->size(490),
            UploadedFile::fake()->image('p2.png')->size(300),
            UploadedFile::fake()->image('p3.png')->size(200),
            UploadedFile::fake()->image('p4.jpg')->size(150),
        ];

        $response = $this->actingAs($player)
            ->postJson('/player/matches/submissions', [
                'match_id'      => 10,
                'team_id'       => 20,
                'type'          => 'dispute',
                'claimed_rank'  => 2,
                'claimed_kills' => 12,
                'reason'        => 'We got 12 squad kills in match 1, not 9.',
                'images'        => $validImages,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'id'            => 99,
                    'type'          => 'dispute',
                    'status'        => 'pending',
                    'claimed_rank'  => 2,
                    'claimed_kills' => 12,
                ],
            ]);

        $this->assertCount(4, $response->json('data.images'));

        // Locked round must block proof submissions
        $match->group->round->status = RoundStatus::Completed;

        $this->actingAs($player)
            ->postJson('/player/matches/submissions', [
                'match_id' => 10,
                'team_id'  => 20,
                'type'     => 'proof',
                'images'   => [UploadedFile::fake()->image('late.png')->size(100)],
            ])
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Round standings are finalized and locked.',
            ]);
    }

    public function test_organizer_can_review_submission_and_scan_stored_proofs_with_ocr(): void
    {
        $this->withoutMiddleware([RoleMiddleware::class]);
        Storage::fake('public');

        $organizer = new User(['name' => 'Org Owner', 'email' => 'org@tournax.gg']);
        $organizer->id = 9;
        $organizer->setRelation('roles', new EloquentCollection());

        $otherOrganizer = new User(['name' => 'Intruder', 'email' => 'bad@tournax.gg']);
        $otherOrganizer->id = 888;
        $otherOrganizer->setRelation('roles', new EloquentCollection());

        $storedPath = 'match-proofs/match-10/team-20/proof1.png';
        Storage::disk('public')->put($storedPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        $match = $this->buildMatchGraph(10, 20, 9, MatchStatus::Completed, RoundStatus::Active);

        $submission = new MatchResultSubmission([
            'match_id'      => 10,
            'team_id'       => 20,
            'submitted_by'  => 55,
            'type'          => MatchSubmissionType::Dispute->value,
            'status'        => MatchSubmissionStatus::Pending->value,
            'claimed_rank'  => 2,
            'claimed_kills' => 12,
            'image_paths'   => [$storedPath],
        ]);
        $submission->id = 77;
        $submission->setRelation('match', $match);

        $updatedSubmission = new MatchResultSubmission([
            'match_id'       => 10,
            'team_id'        => 20,
            'submitted_by'   => 55,
            'type'           => MatchSubmissionType::Dispute->value,
            'status'         => MatchSubmissionStatus::Approved->value,
            'claimed_rank'   => 2,
            'claimed_kills'  => 12,
            'image_paths'    => [$storedPath],
            'reviewed_by'    => 9,
            'organizer_note' => 'Verified via scoreboard proof.',
        ]);
        $updatedSubmission->id = 77;
        $updatedSubmission->setRelation('match', $match);

        $repo = Mockery::mock(MatchResultSubmissionRepositoryInterface::class);
        $repo->shouldReceive('findByIdWithRelations')->times(3)->with(77)->andReturn($submission);
        $repo->shouldReceive('update')
            ->once()
            ->withArgs(function (MatchResultSubmission $model, array $data): bool {
                return $model->id === 77
                    && $data['status'] === 'approved'
                    && $data['reviewed_by'] === 9
                    && $data['organizer_note'] === 'Verified via scoreboard proof.';
            })
            ->andReturn($updatedSubmission);
        $this->app->instance(MatchResultSubmissionRepositoryInterface::class, $repo);

        $notificationRepo = Mockery::mock(NotificationRepositoryInterface::class);
        $notificationRepo->shouldReceive('create')
            ->once()
            ->withArgs(static function (array $payload): bool {
                return $payload['user_id'] === 55
                    && $payload['team_id'] === 20
                    && str_contains((string) $payload['title'], 'Verified');
            })
            ->andReturn(new \App\Models\Notification([
                'user_id' => 55,
                'title'   => 'Score Dispute Verified',
                'message' => 'Organizer note: Verified via scoreboard proof.',
                'type'    => 'tournament_update',
            ]));
        $this->app->instance(PlayerNotificationService::class, new PlayerNotificationService($notificationRepo));

        // Set up OCR dependencies before controller/service resolution
        $team = $match->teams->first();
        $player = new \App\Models\Player(['name' => 'AlphaCaptain', 'team_id' => 20]);
        $player->id = 501;
        $team->setRelation('players', new EloquentCollection([$player]));
        $match->group->setRelation('teams', new EloquentCollection([$team]));

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('findWithResultRelations')->once()->with(10)->andReturn($match);
        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);

        $driverMock = Mockery::mock(MatchScoreboardOcrDriverInterface::class);
        $driverMock->shouldReceive('extractFromImages')
            ->once()
            ->andReturn([[
                'image_index' => 0,
                'lines'       => [
                    ['column' => 'left', 'raw_text' => 'AlphaCaptain 7 finishes', 'ign_guess' => 'AlphaCaptain', 'finishes' => 7, 'detected_rank' => 2],
                ],
            ]]);
        $this->app->instance(MatchScoreboardOcrDriverInterface::class, $driverMock);

        $settingRepo = Mockery::mock(AppSettingRepositoryInterface::class);
        $settingRepo->shouldReceive('getValue')->andReturnUsing(static fn (string $k, ?string $d = null): ?string => $d);
        $this->app->instance(AppSettingRepositoryInterface::class, $settingRepo);

        $usageRepo = Mockery::mock(OcrUsageRepositoryInterface::class);
        $usageRepo->shouldReceive('create')->once()->andReturn(new \App\Models\OcrUsageLog());
        $this->app->instance(OcrUsageRepositoryInterface::class, $usageRepo);

        // Non-owner rejected
        $this->actingAs($otherOrganizer)
            ->patchJson('/organizer/matches/submissions/77/review', ['status' => 'approved'])
            ->assertStatus(403);

        // Owner verifies dispute
        $this->actingAs($organizer)
            ->patchJson('/organizer/matches/submissions/77/review', [
                'status'         => 'approved',
                'organizer_note' => 'Verified via scoreboard proof.',
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data'    => [
                    'id'             => 77,
                    'status'         => 'approved',
                    'organizer_note' => 'Verified via scoreboard proof.',
                ],
            ]);

        // Owner scans proof images via MatchResultsOcrService
        $ocrResponse = $this->actingAs($organizer)
            ->postJson('/organizer/matches/submissions/77/ocr-parse', [
                'driver'        => OcrDriver::Tesseract->value,
                'starting_rank' => 2,
            ]);

        $ocrResponse->assertOk()
            ->assertJson([
                'success' => true,
                'data'    => [
                    'matched_teams' => [
                        [
                            'team_id' => 20,
                            'rank'    => 2,
                            'kills'   => 7,
                        ],
                    ],
                ],
            ]);
    }

    public function test_organizer_can_view_separated_match_proofs_page(): void
    {
        $this->withoutMiddleware([RoleMiddleware::class]);
        Storage::fake('public');

        $organizer = new User(['name' => 'Org Owner', 'email' => 'org@tournax.gg']);
        $organizer->id = 9;
        $organizer->setRelation('roles', new EloquentCollection());

        $otherOrganizer = new User(['name' => 'Intruder', 'email' => 'bad@tournax.gg']);
        $otherOrganizer->id = 888;
        $otherOrganizer->setRelation('roles', new EloquentCollection());

        $match = $this->buildMatchGraph(10, 20, 9, MatchStatus::Completed, RoundStatus::Active);
        $game = new \App\Models\Game(['name' => 'BGMI']);
        $game->id = 1;
        $match->group->round->stage->tournament->setRelation('game', $game);

        $recorded = new \App\Models\MatchResult([
            'match_id'     => 10,
            'team_id'      => 20,
            'rank'         => 4,
            'kills'        => 6,
            'total_points' => 10,
        ]);
        $match->setRelation('results', new EloquentCollection([$recorded]));

        $submission = new MatchResultSubmission([
            'match_id'      => 10,
            'team_id'       => 20,
            'submitted_by'  => 55,
            'type'          => MatchSubmissionType::Dispute->value,
            'status'        => MatchSubmissionStatus::Pending->value,
            'claimed_rank'  => 2,
            'claimed_kills' => 11,
            'reason'        => 'Screenshot proves we placed #2.',
            'image_paths'   => ['match-proofs/match-10/team-20/p1.png'],
        ]);
        $submission->id = 81;
        $submission->setRelation('team', $match->teams->first());
        $submission->setRelation('submittedBy', new User(['name' => 'Captain', 'username' => 'cap']));
        $submission->setRelation('reviewer', null);

        $repo = Mockery::mock(MatchResultSubmissionRepositoryInterface::class);
        $repo->shouldReceive('findMatchForSubmission')->twice()->with(10)->andReturn($match);
        $repo->shouldReceive('getForMatch')->once()->with(10)->andReturn(new EloquentCollection([$submission]));
        $this->app->instance(MatchResultSubmissionRepositoryInterface::class, $repo);

        $this->actingAs($otherOrganizer)
            ->get('/organizer/matches/10/proofs')
            ->assertStatus(403);

        $this->actingAs($organizer)
            ->get('/organizer/matches/10/proofs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Organizer/Matches/Proofs')
                ->where('tournament.id', 300)
                ->where('match.id', 10)
                ->where('summary.total', 1)
                ->where('summary.pending', 1)
                ->where('summary.disputes', 1)
                ->where('submissions.0.id', 81)
                ->where('submissions.0.claimed_rank', 2)
                ->where('submissions.0.recorded_result.rank', 4)
                ->where('submissions.0.recorded_result.kills', 6)
            );
    }

    private function buildMatchGraph(
        int $matchId,
        int $teamId,
        int $ownerId,
        MatchStatus $matchStatus,
        RoundStatus $roundStatus,
    ): GameMatch {
        $tournament = new Tournament([
            'name'       => 'Apex Scrims',
            'slug'       => 'apex-scrims',
            'status'     => TournamentStatus::Live->value,
            'created_by' => $ownerId,
        ]);
        $tournament->id = 300;

        $stage = new Stage(['name' => 'Stage 1', 'status' => StageStatus::Active->value]);
        $stage->id = 40;
        $stage->setRelation('tournament', $tournament);

        $round = new Round(['name' => 'Round 1', 'status' => $roundStatus->value]);
        $round->id = 50;
        $round->setRelation('stage', $stage);

        $group = new Group(['name' => 'Group A', 'status' => \App\Enums\GroupStatus::Active->value]);
        $group->id = 60;
        $group->setRelation('round', $round);
        $group->setRelation('teams', new EloquentCollection());

        $team = new Team(['name' => 'Team Alpha', 'short_name' => 'ALP']);
        $team->id = $teamId;
        $team->setRelation('players', new EloquentCollection());

        $match = new GameMatch(['name' => 'Match 1', 'match_number' => 1, 'status' => $matchStatus->value]);
        $match->id = $matchId;
        $match->setRelation('group', $group);
        $match->setRelation('teams', new EloquentCollection([$team]));
        $match->setRelation('results', new EloquentCollection());

        return $match;
    }
}
