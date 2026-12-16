<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\DTOs\ImportMatchResultsDTO;
use App\DTOs\PlayerResultDTO;
use App\DTOs\SubmitMatchResultsDTO;
use App\DTOs\TeamResultDTO;
use App\Exceptions\MatchException;
use App\Exceptions\SpreadsheetImportValidationException;
use App\Models\GameMatch;
use App\Models\MatchResult;
use App\Models\Player;
use App\Models\PlayerResult;
use App\Models\Team;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Services\MatchResultService;
use App\Services\Player\PlayerNotificationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class MatchResultsExcelService
{
    private const MAX_REPORTED_ERRORS = 15;
    private const TEAM_SHEET_NAME = 'Team Results';
    private const PLAYER_SHEET_NAME = 'Player Results';

    private const TEAM_HEADER = ['team_name', 'rank', 'kills', 'bonus_points', 'penalty_points', 'survival_time'];
    private const PLAYER_HEADER = ['team_name', 'player_name', 'game_uid', 'kills', 'assists', 'damage', 'headshots', 'revives', 'healing', 'survival_time', 'finishes'];

    /**
     * @var array<string, list<string>>
     */
    private const TEAM_HEADER_ALIASES = [
        'team_name'      => ['team_name', 'team', 'squad_name', 'squad', 'teamname'],
        'rank'           => ['rank', 'placement', 'pos', 'position', 'place'],
        'kills'          => ['kills', 'team_kills', 'squad_kills', 'total_kills'],
        'bonus_points'   => ['bonus_points', 'bonus', 'bonus_pts'],
        'penalty_points' => ['penalty_points', 'penalty', 'penalty_pts', 'deduction'],
        'survival_time'  => ['survival_time', 'survival', 'time_survived'],
    ];

    /**
     * @var array<string, list<string>>
     */
    private const PLAYER_HEADER_ALIASES = [
        'team_name'     => ['team_name', 'team', 'squad_name', 'squad', 'teamname'],
        'player_name'   => ['player_name', 'player', 'ign', 'in_game_name', 'playername'],
        'game_uid'      => ['game_uid', 'uid', 'player_uid', 'game_id', 'gameuid'],
        'kills'         => ['kills', 'player_kills', 'kill'],
        'assists'       => ['assists', 'assist'],
        'damage'        => ['damage', 'dmg'],
        'headshots'     => ['headshots', 'headshot', 'hs'],
        'revives'       => ['revives', 'revive'],
        'healing'       => ['healing', 'heals', 'heal'],
        'survival_time' => ['survival_time', 'survival', 'time_survived'],
        'finishes'      => ['finishes', 'finish'],
    ];

    public function __construct(
        private readonly MatchRepositoryInterface $matchRepository,
        private readonly MatchResultService $matchResultService,
        private readonly PlayerNotificationService $notificationService,
        private readonly SpreadsheetWorkbookService $workbookService,
    ) {}

    public function generateSampleWorkbook(GameMatch $match): string
    {
        $match->loadMissing('teams.players');
        $slottedTeams = $this->getSlottedTeams($match);

        $teamRows   = [];
        $playerRows = [];

        if ($slottedTeams->isNotEmpty()) {
            foreach ($slottedTeams as $team) {
                $teamRows[] = [$team->name, '', '', '', '', ''];
                foreach ($team->players as $player) {
                    $playerRows[] = [$team->name, $player->name, $player->game_uid ?? '', '', '', '', '', '', '', '', ''];
                }
            }
        } else {
            $teamRows = [
                ['Alpha Warriors', '1', '12', '0', '0', '1650'],
                ['Apex Legends', '2', '8', '0', '0', '1590'],
            ];
            $playerRows = [
                ['Alpha Warriors', 'Alpha_P1', '5123456701', '5', '2', '840', '2', '1', '120', '1650', '5'],
                ['Alpha Warriors', 'Alpha_P2', '5123456702', '4', '1', '690', '1', '0', '80', '1650', '4'],
                ['Apex Legends', 'Apex_P1', '5223456701', '5', '1', '720', '2', '1', '110', '1590', '5'],
                ['Apex Legends', 'Apex_P2', '5223456702', '3', '2', '510', '0', '1', '90', '1540', '3'],
            ];
        }

        return $this->workbookService->writeMultiSheetXlsx('tournax-match-results-sample-', [
            ['name' => self::TEAM_SHEET_NAME, 'header' => self::TEAM_HEADER, 'rows' => $teamRows],
            ['name' => self::PLAYER_SHEET_NAME, 'header' => self::PLAYER_HEADER, 'rows' => $playerRows],
        ]);
    }

    public function exportMatchResultsWorkbook(GameMatch $match): string
    {
        $match->loadMissing('results.team', 'playerResults.team', 'playerResults.player');

        $sortedResults = $match->results->sortBy('rank')->values();
        $rankOrder     = [];
        $teamRows      = [];

        foreach ($sortedResults as $result) {
            /** @var MatchResult $result */
            $rankOrder[(int) $result->team_id] = (int) $result->rank;
            $teamRows[]                        = [
                $result->team?->name ?? '',
                (string) $result->rank,
                (string) $result->kills,
                (string) $result->bonus_points,
                (string) $result->penalty_points,
                (string) $result->survival_time,
            ];
        }

        $sortedPlayers = $match->playerResults
            ->sortBy(static fn (PlayerResult $pr): array => [
                $rankOrder[(int) $pr->team_id] ?? PHP_INT_MAX,
                strtolower($pr->player?->name ?? ''),
            ])
            ->values();

        $playerRows = [];
        foreach ($sortedPlayers as $pr) {
            $playerRows[] = [
                $pr->team?->name ?? '',
                $pr->player?->name ?? '',
                $pr->player?->game_uid ?? '',
                (string) $pr->kills,
                (string) $pr->assists,
                (string) $pr->damage,
                (string) $pr->headshots,
                (string) $pr->revives,
                (string) $pr->healing,
                (string) $pr->survival_time,
                (string) $pr->finishes,
            ];
        }

        return $this->workbookService->writeMultiSheetXlsx('tournax-match-results-export-', [
            ['name' => self::TEAM_SHEET_NAME, 'header' => self::TEAM_HEADER, 'rows' => $teamRows],
            ['name' => self::PLAYER_SHEET_NAME, 'header' => self::PLAYER_HEADER, 'rows' => $playerRows],
        ]);
    }

    /**
     * @return array{
     *     teams_recorded: int,
     *     players_recorded: int,
     *     rows_processed: int,
     *     tournament_id: int,
     *     match_id: int,
     *     report: array<string, mixed>
     * }
     *
     * @throws MatchException
     * @throws ValidationException
     */
    public function import(ImportMatchResultsDTO $dto): array
    {
        $match = $this->matchRepository->findWithResultRelations($dto->matchId);
        $this->assertOrganizer($match, $dto->organizerId);

        $slottedTeams = $this->getSlottedTeams($match);
        if ($slottedTeams->isEmpty()) {
            throw new MatchException('No squads have a slot assigned in this match yet. Assign slots first.', 400);
        }

        $parsedSheets = $this->extractSheets($dto);
        $planned      = $this->validateAndBuildDtos($match, $slottedTeams, $parsedSheets['team_rows'], $parsedSheets['player_rows']);

        DB::transaction(function () use ($match, $planned): void {
            $this->matchResultService->submitResults(new SubmitMatchResultsDTO(
                matchId: $match->id,
                results: $planned['team_dtos'],
            ));
        });

        if ($match->isTournamentMatch()) {
            $this->notificationService->notifyResultsUploaded($match);
        }

        $totalProcessed = count($parsedSheets['team_rows']) + count($parsedSheets['player_rows']);
        $teamsCount     = count($planned['team_dtos']);
        $playersCount   = $planned['players_count'];
        $tournamentId   = $match->isTournamentMatch()
            ? (int) $match->group?->round?->stage?->tournament_id
            : 0;
        $scrimSeriesId  = $match->isScrimMatch()
            ? (int) ($match->scrimSession?->scrim_series_id ?? 0)
            : 0;

        $report = $this->workbookService->buildImportReport(
            scope:     'match_results',
            title:     "Match Results Import Report (Match #{$match->match_number})",
            processed: $totalProcessed,
            succeeded: $teamsCount,
            skipped:   0,
            failed:    0,
            details:   ['teams_recorded' => $teamsCount, 'players_recorded' => $playersCount],
            logs:      $planned['logs'],
        );

        Log::info('Organizer imported 2-sheet match results from spreadsheet', [
            'organizer_id'     => $dto->organizerId,
            'tournament_id'    => $tournamentId ?: null,
            'scrim_series_id'  => $scrimSeriesId ?: null,
            'match_id'         => $match->id,
            'teams_recorded'   => $teamsCount,
            'players_recorded' => $playersCount,
        ]);

        return [
            'teams_recorded'   => $teamsCount,
            'players_recorded' => $playersCount,
            'rows_processed'   => $totalProcessed,
            'tournament_id'    => $tournamentId,
            'scrim_series_id'  => $scrimSeriesId,
            'match_id'         => $match->id,
            'report'           => $report,
        ];
    }

    /**
     * @return Collection<int, Team>
     */
    private function getSlottedTeams(GameMatch $match): Collection
    {
        return $match->teams
            ->filter(static fn (Team $t): bool => (int) ($t->pivot?->slot ?? 0) > 0)
            ->sortBy(static fn (Team $t): array => [(int) ($t->pivot?->slot ?? 0), strtolower($t->name)])
            ->values();
    }

    /**
     * @return array{
     *     team_rows: list<array{row_number: int, team_name: string, raw_rank: ?string, raw_kills: ?string, raw_bonus: ?string, raw_penalty: ?string, raw_survival: ?string}>,
     *     player_rows: list<array{row_number: int, team_name: string, player_name: ?string, game_uid: ?string, stats: array<string, ?string>}>
     * }
     *
     * @throws ValidationException
     */
    private function extractSheets(ImportMatchResultsDTO $dto): array
    {
        $sheets    = $this->workbookService->readAllSheets($dto->file);
        $teamSheet = null;
        $playerSheet = null;

        foreach ($sheets as $sheet) {
            $lowerName = strtolower($sheet['name']);
            if ($teamSheet === null && str_contains($lowerName, 'team')) {
                $teamSheet = $sheet;
                continue;
            }
            if ($playerSheet === null && str_contains($lowerName, 'player')) {
                $playerSheet = $sheet;
            }
        }

        $teamSheet ??= $sheets[0] ?? null;
        if ($playerSheet === null && count($sheets) > 1) {
            $playerSheet = $sheets[1];
        }

        if ($teamSheet === null || count($teamSheet['rows']) < 2) {
            throw SpreadsheetImportValidationException::withReport([
                'file' => 'The "Team Results" sheet must contain a header row and at least one team result row.',
            ], $this->workbookService->buildImportReport(
                scope:     'match_results',
                title:     'Match Results Import Report',
                processed: 0,
                succeeded: 0,
                skipped:   0,
                failed:    1,
                details:   ['teams_recorded' => 0, 'players_recorded' => 0],
                logs:      [['row' => 'Team Results', 'status' => 'failed', 'label' => 'Workbook', 'message' => 'Missing header or team rows in Sheet 1 (Team Results).']],
            ));
        }

        $teamRows   = $this->parseTeamSheetRows($teamSheet['rows']);
        $playerRows = ($playerSheet !== null && count($playerSheet['rows']) >= 2)
            ? $this->parsePlayerSheetRows($playerSheet['rows'])
            : [];

        return [
            'team_rows'   => $teamRows,
            'player_rows' => $playerRows,
        ];
    }

    /**
     * @param list<array{row_number: int, cells: list<string>}> $rawRows
     * @return list<array{row_number: int, team_name: string, raw_rank: ?string, raw_kills: ?string, raw_bonus: ?string, raw_penalty: ?string, raw_survival: ?string}>
     */
    private function parseTeamSheetRows(array $rawRows): array
    {
        $header    = array_shift($rawRows);
        $columnMap = $this->workbookService->resolveHeaderMap(
            $header['cells'],
            self::TEAM_HEADER_ALIASES,
            ['team_name', 'rank'],
            self::TEAM_SHEET_NAME,
        );

        $parsed = [];
        foreach ($rawRows as $row) {
            $cells    = $row['cells'];
            $parsed[] = [
                'row_number'   => $row['row_number'],
                'team_name'    => $this->workbookService->pickCell($cells, $columnMap, 'team_name') ?? '',
                'raw_rank'     => $this->workbookService->pickNullableCell($cells, $columnMap, 'rank'),
                'raw_kills'    => $this->workbookService->pickNullableCell($cells, $columnMap, 'kills'),
                'raw_bonus'    => $this->workbookService->pickNullableCell($cells, $columnMap, 'bonus_points'),
                'raw_penalty'  => $this->workbookService->pickNullableCell($cells, $columnMap, 'penalty_points'),
                'raw_survival' => $this->workbookService->pickNullableCell($cells, $columnMap, 'survival_time'),
            ];
        }

        return $parsed;
    }

    /**
     * @param list<array{row_number: int, cells: list<string>}> $rawRows
     * @return list<array{row_number: int, team_name: string, player_name: ?string, game_uid: ?string, stats: array<string, ?string>}>
     */
    private function parsePlayerSheetRows(array $rawRows): array
    {
        $header    = array_shift($rawRows);
        $columnMap = $this->workbookService->resolveHeaderMap(
            $header['cells'],
            self::PLAYER_HEADER_ALIASES,
            ['team_name'],
            self::PLAYER_SHEET_NAME,
        );

        if (! isset($columnMap['player_name']) && ! isset($columnMap['game_uid'])) {
            throw ValidationException::withMessages([
                'file' => self::PLAYER_SHEET_NAME . ': Include either a "player_name" or "game_uid" column.',
            ]);
        }

        $parsed = [];
        foreach ($rawRows as $row) {
            $cells    = $row['cells'];
            $parsed[] = [
                'row_number'  => $row['row_number'],
                'team_name'   => $this->workbookService->pickCell($cells, $columnMap, 'team_name') ?? '',
                'player_name' => $this->workbookService->pickNullableCell($cells, $columnMap, 'player_name'),
                'game_uid'    => $this->workbookService->pickNullableCell($cells, $columnMap, 'game_uid'),
                'stats'       => [
                    'kills'         => $this->workbookService->pickNullableCell($cells, $columnMap, 'kills'),
                    'assists'       => $this->workbookService->pickNullableCell($cells, $columnMap, 'assists'),
                    'damage'        => $this->workbookService->pickNullableCell($cells, $columnMap, 'damage'),
                    'headshots'     => $this->workbookService->pickNullableCell($cells, $columnMap, 'headshots'),
                    'revives'       => $this->workbookService->pickNullableCell($cells, $columnMap, 'revives'),
                    'healing'       => $this->workbookService->pickNullableCell($cells, $columnMap, 'healing'),
                    'survival_time' => $this->workbookService->pickNullableCell($cells, $columnMap, 'survival_time'),
                    'finishes'      => $this->workbookService->pickNullableCell($cells, $columnMap, 'finishes'),
                ],
            ];
        }

        return $parsed;
    }

    /**
     * @param Collection<int, Team> $slottedTeams
     * @param list<array{row_number: int, team_name: string, raw_rank: ?string, raw_kills: ?string, raw_bonus: ?string, raw_penalty: ?string, raw_survival: ?string}> $teamRows
     * @param list<array{row_number: int, team_name: string, player_name: ?string, game_uid: ?string, stats: array<string, ?string>}> $playerRows
     * @return array{
     *     team_dtos: list<TeamResultDTO>,
     *     players_count: int,
     *     logs: list<array{row: string, status: string, label: string, message: string}>
     * }
     *
     * @throws SpreadsheetImportValidationException
     */
    private function validateAndBuildDtos(GameMatch $match, Collection $slottedTeams, array $teamRows, array $playerRows): array
    {
        $groupTeamIds = $match->group->teams->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $teamsByName  = [];
        foreach ($slottedTeams as $team) {
            if (in_array((int) $team->id, $groupTeamIds, true)) {
                $teamsByName[mb_strtolower(trim($team->name))] = $team;
            }
        }

        $errors         = [];
        $failedLogs     = [];
        $failedRowKeys  = [];
        $recordFailure  = static function (string $sheet, int $rowNumber, string $label, string $message) use (&$errors, &$failedLogs, &$failedRowKeys): void {
            $rowTag                 = "{$sheet} • Row {$rowNumber}";
            $errors[]               = "{$rowTag}: {$message}";
            $failedRowKeys[$rowTag] = true;
            $failedLogs[]           = [
                'row'     => $rowTag,
                'status'  => 'failed',
                'label'   => $label !== '' ? $label : 'Row',
                'message' => $message,
            ];
        };

        // 1. Validate Team Results sheet
        $seenTeamIds = [];
        $seenRanks   = [];
        $parsedTeams = [];

        foreach ($teamRows as $row) {
            $teamKey = mb_strtolower(trim($row['team_name']));
            $team    = $teamsByName[$teamKey] ?? null;

            if ($row['team_name'] === '') {
                $recordFailure(self::TEAM_SHEET_NAME, $row['row_number'], '', 'team_name is required.');
                continue;
            }
            if ($team === null) {
                $recordFailure(self::TEAM_SHEET_NAME, $row['row_number'], $row['team_name'], "Squad '{$row['team_name']}' is not assigned a slot in this match.");
                continue;
            }

            $teamId = (int) $team->id;
            if (isset($seenTeamIds[$teamId])) {
                $recordFailure(self::TEAM_SHEET_NAME, $row['row_number'], $team->name, "Duplicate squad '{$team->name}' (first seen at row {$seenTeamIds[$teamId]}).");
            } else {
                $seenTeamIds[$teamId] = $row['row_number'];
            }

            $rank = $this->parseIntInRange($row['raw_rank'], 1, 100, true, self::TEAM_SHEET_NAME, $row['row_number'], $team->name, 'rank', $recordFailure);
            if ($rank !== null) {
                if (isset($seenRanks[$rank])) {
                    $recordFailure(self::TEAM_SHEET_NAME, $row['row_number'], $team->name, "Duplicate rank #{$rank} (already used at row {$seenRanks[$rank]}).");
                } else {
                    $seenRanks[$rank] = $row['row_number'];
                }
            }

            $explicitKills = $row['raw_kills'] !== null
                ? $this->parseIntInRange($row['raw_kills'], 0, 500, false, self::TEAM_SHEET_NAME, $row['row_number'], $team->name, 'kills', $recordFailure)
                : null;
            $bonus         = $this->parseIntInRange($row['raw_bonus'], 0, 1000, false, self::TEAM_SHEET_NAME, $row['row_number'], $team->name, 'bonus_points', $recordFailure) ?? 0;
            $penalty       = $this->parseIntInRange($row['raw_penalty'], 0, 1000, false, self::TEAM_SHEET_NAME, $row['row_number'], $team->name, 'penalty_points', $recordFailure) ?? 0;
            $survival      = $this->parseIntInRange($row['raw_survival'], 0, 100000, false, self::TEAM_SHEET_NAME, $row['row_number'], $team->name, 'survival_time', $recordFailure) ?? 0;

            $parsedTeams[$teamId] = [
                'row_number'     => $row['row_number'],
                'team'           => $team,
                'rank'           => $rank ?? 1,
                'explicit_kills' => $explicitKills,
                'bonus'          => $bonus,
                'penalty'        => $penalty,
                'survival'       => $survival,
                'players'        => [],
            ];
        }

        // 2. Validate Player Results sheet
        $seenPlayerIds = [];
        $playerLogs    = [];

        foreach ($playerRows as $row) {
            $teamKey = mb_strtolower(trim($row['team_name']));
            $team    = $teamsByName[$teamKey] ?? null;

            if ($row['team_name'] === '') {
                $recordFailure(self::PLAYER_SHEET_NAME, $row['row_number'], $row['player_name'] ?? '', 'team_name is required on every player row.');
                continue;
            }
            if ($team === null || ! isset($parsedTeams[(int) $team->id])) {
                $recordFailure(self::PLAYER_SHEET_NAME, $row['row_number'], $row['team_name'], "Squad '{$row['team_name']}' must exist in both this match and the 'Team Results' sheet.");
                continue;
            }

            $teamId = (int) $team->id;
            $player = $this->findTeamPlayer($team, $row['player_name'], $row['game_uid']);

            if ($row['player_name'] === null && $row['game_uid'] === null) {
                $recordFailure(self::PLAYER_SHEET_NAME, $row['row_number'], $team->name, 'Either player_name or game_uid is required.');
                continue;
            }
            if ($player === null) {
                $identifier = $row['player_name'] ?? $row['game_uid'] ?? '';
                $recordFailure(self::PLAYER_SHEET_NAME, $row['row_number'], $team->name, "Player '{$identifier}' was not found on squad '{$team->name}'.");
                continue;
            }

            $playerId = (int) $player->id;
            if (isset($seenPlayerIds[$playerId])) {
                $recordFailure(self::PLAYER_SHEET_NAME, $row['row_number'], $player->name, "Duplicate player '{$player->name}' (first seen at row {$seenPlayerIds[$playerId]}).");
                continue;
            }
            $seenPlayerIds[$playerId] = $row['row_number'];

            $label     = "{$team->name} / {$player->name}";
            $kills     = $this->parseIntInRange($row['stats']['kills'], 0, 100, false, self::PLAYER_SHEET_NAME, $row['row_number'], $label, 'kills', $recordFailure) ?? 0;
            $assists   = $this->parseIntInRange($row['stats']['assists'], 0, 100, false, self::PLAYER_SHEET_NAME, $row['row_number'], $label, 'assists', $recordFailure) ?? 0;
            $damage    = $this->parseIntInRange($row['stats']['damage'], 0, 100000, false, self::PLAYER_SHEET_NAME, $row['row_number'], $label, 'damage', $recordFailure) ?? 0;
            $headshots = $this->parseIntInRange($row['stats']['headshots'], 0, 100, false, self::PLAYER_SHEET_NAME, $row['row_number'], $label, 'headshots', $recordFailure) ?? 0;
            $revives   = $this->parseIntInRange($row['stats']['revives'], 0, 100, false, self::PLAYER_SHEET_NAME, $row['row_number'], $label, 'revives', $recordFailure) ?? 0;
            $healing   = $this->parseIntInRange($row['stats']['healing'], 0, 100000, false, self::PLAYER_SHEET_NAME, $row['row_number'], $label, 'healing', $recordFailure) ?? 0;
            $survival  = $this->parseIntInRange($row['stats']['survival_time'], 0, 100000, false, self::PLAYER_SHEET_NAME, $row['row_number'], $label, 'survival_time', $recordFailure) ?? 0;
            $finishes  = $this->parseIntInRange($row['stats']['finishes'], 0, 100, false, self::PLAYER_SHEET_NAME, $row['row_number'], $label, 'finishes', $recordFailure) ?? 0;

            $parsedTeams[$teamId]['players'][] = new PlayerResultDTO(
                playerId:     $playerId,
                kills:        $kills,
                assists:      $assists,
                damage:       $damage,
                headshots:    $headshots,
                revives:      $revives,
                healing:      $healing,
                survivalTime: $survival,
                finishes:     $finishes,
            );

            $playerLogs[] = [
                'row'     => self::PLAYER_SHEET_NAME . " • Row {$row['row_number']}",
                'status'  => 'success',
                'label'   => $label,
                'message' => "{$kills} kill(s), {$damage} damage, {$assists} assist(s).",
            ];
        }

        // 3. Cross-sheet kill sum check & build TeamResultDTOs
        $teamDtos     = [];
        $teamLogs     = [];
        $playersCount = 0;

        foreach ($parsedTeams as $teamId => $entry) {
            $playerKillsSum = array_sum(array_map(static fn (PlayerResultDTO $p): int => $p->kills, $entry['players']));
            $teamKills      = $entry['explicit_kills'] ?? $playerKillsSum;

            if ($entry['explicit_kills'] !== null && $playerKillsSum > $entry['explicit_kills']) {
                $recordFailure(
                    self::TEAM_SHEET_NAME,
                    $entry['row_number'],
                    $entry['team']->name,
                    "Total player kills ({$playerKillsSum}) in 'Player Results' cannot exceed squad kills ({$entry['explicit_kills']}).",
                );
            }

            $teamDtos[] = new TeamResultDTO(
                teamId:        $teamId,
                rank:          $entry['rank'],
                kills:         $teamKills,
                bonusPoints:   $entry['bonus'],
                penaltyPoints: $entry['penalty'],
                survivalTime:  $entry['survival'],
                players:       $entry['players'],
            );

            $playersCount += count($entry['players']);
            $teamLogs[]    = [
                'row'     => self::TEAM_SHEET_NAME . " • Row {$entry['row_number']}",
                'status'  => 'success',
                'label'   => $entry['team']->name,
                'message' => "Rank #{$entry['rank']}, {$teamKills} kill(s), " . count($entry['players']) . ' player row(s).',
            ];
        }

        if ($errors !== []) {
            $truncated = array_slice($errors, 0, self::MAX_REPORTED_ERRORS);
            if (count($errors) > self::MAX_REPORTED_ERRORS) {
                $remaining   = count($errors) - self::MAX_REPORTED_ERRORS;
                $truncated[] = "...and {$remaining} more error(s).";
            }

            $report = $this->workbookService->buildImportReport(
                scope:     'match_results',
                title:     "Match Results Import Report (Match #{$match->match_number})",
                processed: count($teamRows) + count($playerRows),
                succeeded: 0,
                skipped:   0,
                failed:    count($failedRowKeys),
                details:   ['teams_recorded' => 0, 'players_recorded' => 0],
                logs:      $failedLogs,
            );

            throw SpreadsheetImportValidationException::withReport([
                'file' => implode("\n", $truncated),
            ], $report);
        }

        return [
            'team_dtos'     => $teamDtos,
            'players_count' => $playersCount,
            'logs'          => array_merge($teamLogs, $playerLogs),
        ];
    }

    /**
     * @param callable(string, int, string, string): void $recordFailure
     */
    private function parseIntInRange(
        ?string $raw,
        int $min,
        int $max,
        bool $required,
        string $sheet,
        int $rowNumber,
        string $label,
        string $column,
        callable $recordFailure,
    ): ?int {
        if ($raw === null) {
            if ($required) {
                $recordFailure($sheet, $rowNumber, $label, "{$column} is required.");
            }

            return null;
        }

        if (! preg_match('/^\d+$/', $raw)) {
            $recordFailure($sheet, $rowNumber, $label, "{$column} '{$raw}' must be a whole number ({$min}–{$max}).");

            return null;
        }

        $value = (int) $raw;
        if ($value < $min || $value > $max) {
            $recordFailure($sheet, $rowNumber, $label, "{$column} '{$raw}' must be between {$min} and {$max}.");

            return null;
        }

        return $value;
    }

    private function findTeamPlayer(Team $team, ?string $playerName, ?string $gameUid): ?Player
    {
        if ($gameUid !== null) {
            $normalizedUid = strtolower(trim($gameUid));
            $byUid         = $team->players->first(
                static fn (Player $p): bool => $p->game_uid !== null && strtolower(trim($p->game_uid)) === $normalizedUid
            );
            if ($byUid !== null) {
                return $byUid;
            }
        }

        if ($playerName !== null) {
            $normalizedName = mb_strtolower(trim($playerName));
            return $team->players->first(
                static fn (Player $p): bool => mb_strtolower(trim($p->name)) === $normalizedName
            );
        }

        return null;
    }

    private function assertOrganizer(GameMatch $match, int $userId): void
    {
        if (! \App\Support\OrganizerMatchAuthorization::ownsByUserId($match, $userId)) {
            throw new MatchException('Only the organizer can perform this action.', 403);
        }
    }
}
