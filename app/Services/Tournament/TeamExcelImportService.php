<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\DTOs\CreatePlayerDTO;
use App\DTOs\CreateTeamDTO;
use App\DTOs\ImportedTeamPlayerRowDTO;
use App\DTOs\ImportTeamsPlayersDTO;
use App\Enums\PlayerRole;
use App\Enums\TournamentTeamStatus;
use App\Exceptions\TeamException;
use App\Models\Tournament;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\ReaderInterface;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Throwable;

class TeamExcelImportService
{
    private const MAX_REPORTED_ERRORS = 15;
    private const MAX_TEAM_NAME_LENGTH = 40;

    /**
     * @var array<string, list<string>>
     */
    private const HEADER_ALIASES = [
        'team_name'   => ['team_name', 'team', 'squad_name', 'squad', 'teamname'],
        'short_name'  => ['short_name', 'tag', 'team_tag', 'short', 'shortname'],
        'country'     => ['country', 'region', 'country_code'],
        'player_name' => ['player_name', 'player', 'ign', 'in_game_name', 'playername'],
        'game_uid'    => ['game_uid', 'uid', 'player_uid', 'game_id', 'gameuid'],
        'role'        => ['role', 'player_role', 'position'],
    ];

    public function __construct(
        private readonly TournamentRepositoryInterface $tournamentRepository,
        private readonly TeamRepositoryInterface $teamRepository,
    ) {}

    private const SAMPLE_HEADER_ROW = ['team_name', 'short_name', 'country', 'player_name', 'game_uid', 'role'];

    /**
     * Build a downloadable sample .xlsx workbook tailored to the tournament's roster size.
     */
    public function generateSampleWorkbook(Tournament $tournament): string
    {
        $rolesPerSquad  = [PlayerRole::IGL->value, PlayerRole::Fragger->value, PlayerRole::Support->value, PlayerRole::Sniper->value, PlayerRole::Scout->value];
        $playersPerTeam = max(1, min(4, (int) ($tournament->max_players_per_team ?: 4)));

        $sampleSquads = [
            ['name' => 'Alpha Warriors', 'tag' => 'ALPH', 'country' => 'IND', 'prefix' => 'Alpha', 'uidBase' => 5123456701],
            ['name' => 'Apex Legends',   'tag' => 'APEX', 'country' => 'IND', 'prefix' => 'Apex',  'uidBase' => 5223456701],
        ];

        $rows = [];
        foreach ($sampleSquads as $squad) {
            for ($i = 0; $i < $playersPerTeam; $i++) {
                $rows[] = [
                    $squad['name'],
                    $squad['tag'],
                    $squad['country'],
                    $squad['prefix'] . '_P' . ($i + 1),
                    (string) ($squad['uidBase'] + $i),
                    $rolesPerSquad[$i] ?? PlayerRole::Fragger->value,
                ];
            }
        }

        return $this->writeTeamsWorkbook('tournax-teams-sample-', $rows);
    }

    /**
     * Export all teams and their players registered in a tournament using the import-compatible .xlsx format.
     */
    public function exportTournamentWorkbook(Tournament $tournament): string
    {
        $teams = $this->teamRepository->getByTournament($tournament->id);
        $rows  = [];

        foreach ($teams as $team) {
            if ($team->players->isEmpty()) {
                $rows[] = [
                    $team->name,
                    $team->short_name ?? '',
                    $team->country ?? '',
                    '',
                    '',
                    '',
                ];
                continue;
            }

            foreach ($team->players as $player) {
                $roleValue = $player->role instanceof PlayerRole
                    ? $player->role->value
                    : (string) ($player->role ?? '');

                $rows[] = [
                    $team->name,
                    $team->short_name ?? '',
                    $team->country ?? '',
                    $player->name,
                    $player->game_uid ?? '',
                    $roleValue,
                ];
            }
        }

        return $this->writeTeamsWorkbook('tournax-teams-export-', $rows);
    }

    /**
     * @param list<list<string>> $rows
     */
    private function writeTeamsWorkbook(string $filenamePrefix, array $rows): string
    {
        $tempPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $filenamePrefix . Str::random(10) . '.xlsx';
        $writer   = new XlsxWriter();
        $writer->openToFile($tempPath);

        $writer->addRow(Row::fromValues(self::SAMPLE_HEADER_ROW));

        foreach ($rows as $rowValues) {
            $writer->addRow(Row::fromValues($rowValues));
        }

        $writer->close();

        return $tempPath;
    }

    /**
     * Parse, validate, and persist squads + players from an uploaded spreadsheet.
     *
     * @return array{teams_created: int, players_created: int, teams_skipped: int, rows_processed: int}
     *
     * @throws TeamException
     * @throws ValidationException
     */
    public function import(ImportTeamsPlayersDTO $dto): array
    {
        $rows = $this->readSpreadsheetRows($dto);

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'No team rows were found in the uploaded spreadsheet.',
            ]);
        }

        return DB::transaction(function () use ($dto, $rows): array {
            $tournament = $this->tournamentRepository->lockForRegistration($dto->tournamentId);
            $this->assertOrganizer($tournament, $dto->organizerId);

            $grouped = $this->validateAndGroupRows($rows, $tournament, $dto->skipExisting);

            $teamsCreated   = 0;
            $playersCreated = 0;

            foreach ($grouped['teams_to_create'] as $teamGroup) {
                $team = $this->teamRepository->create(new CreateTeamDTO(
                    name:      $teamGroup['name'],
                    shortName: $teamGroup['short_name'],
                    country:   $teamGroup['country'],
                    createdBy: $dto->organizerId,
                ));

                $this->teamRepository->registerToTournament(
                    $team->id,
                    $tournament->id,
                    TournamentTeamStatus::Approved,
                );

                $teamsCreated++;

                foreach ($teamGroup['players'] as $playerRow) {
                    $this->teamRepository->addPlayer(new CreatePlayerDTO(
                        teamId:  $team->id,
                        name:    (string) $playerRow->playerName,
                        gameUid: $playerRow->gameUid,
                        role:    $playerRow->role ?? PlayerRole::Fragger->value,
                        country: $playerRow->country ?? $teamGroup['country'],
                        addedBy: $dto->organizerId,
                    ));
                    $playersCreated++;
                }
            }

            Log::info('Organizer imported teams and players from spreadsheet', [
                'organizer_id'    => $dto->organizerId,
                'tournament_id'   => $tournament->id,
                'teams_created'   => $teamsCreated,
                'players_created' => $playersCreated,
                'teams_skipped'   => $grouped['teams_skipped'],
                'rows_processed'  => count($rows),
            ]);

            return [
                'teams_created'   => $teamsCreated,
                'players_created' => $playersCreated,
                'teams_skipped'   => $grouped['teams_skipped'],
                'rows_processed'  => count($rows),
            ];
        });
    }

    /**
     * @return list<ImportedTeamPlayerRowDTO>
     *
     * @throws ValidationException
     */
    private function readSpreadsheetRows(ImportTeamsPlayersDTO $dto): array
    {
        $extension = strtolower($dto->file->getClientOriginalExtension());
        $reader    = $this->createReader($extension);

        try {
            $reader->open($dto->file->getRealPath());
        } catch (Throwable $e) {
            throw ValidationException::withMessages([
                'file' => 'Unable to read spreadsheet file: ' . $e->getMessage(),
            ]);
        }

        $columnMap = null;
        $parsed    = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $rowIndex => $row) {
                    $cells = array_map(fn ($value): string => $this->normalizeCell($value), $row->toArray());

                    if ($this->isBlankRow($cells)) {
                        continue;
                    }

                    if ($columnMap === null) {
                        $columnMap = $this->resolveHeaderMap($cells);
                        continue;
                    }

                    $parsed[] = new ImportedTeamPlayerRowDTO(
                        rowNumber:  $rowIndex,
                        teamName:   $this->pickCell($cells, $columnMap, 'team_name') ?? '',
                        shortName:  $this->pickNullableCell($cells, $columnMap, 'short_name'),
                        country:    $this->uppercaseOrNull($this->pickNullableCell($cells, $columnMap, 'country')),
                        playerName: $this->pickNullableCell($cells, $columnMap, 'player_name'),
                        gameUid:    $this->pickNullableCell($cells, $columnMap, 'game_uid'),
                        role:       $this->parseRoleValue($this->pickNullableCell($cells, $columnMap, 'role')),
                    );
                }
                break; // First worksheet only
            }
        } finally {
            $reader->close();
        }

        if ($columnMap === null) {
            throw ValidationException::withMessages([
                'file' => 'The spreadsheet must include a header row with a "team_name" column.',
            ]);
        }

        return $parsed;
    }

    private function createReader(string $extension): ReaderInterface
    {
        return match ($extension) {
            'csv', 'txt' => new CsvReader(),
            default      => new XlsxReader(),
        };
    }

    /**
     * @param list<string> $headerCells
     * @return array<string, int>
     *
     * @throws ValidationException
     */
    private function resolveHeaderMap(array $headerCells): array
    {
        $map = [];

        foreach ($headerCells as $idx => $rawHeader) {
            $normalized = strtolower((string) preg_replace('/[^a-z0-9]+/i', '_', trim($rawHeader)));
            $normalized = trim($normalized, '_');

            foreach (self::HEADER_ALIASES as $canonical => $aliases) {
                if (in_array($normalized, $aliases, true) && ! isset($map[$canonical])) {
                    $map[$canonical] = $idx;
                }
            }
        }

        if (! isset($map['team_name'])) {
            throw ValidationException::withMessages([
                'file' => 'Missing required "team_name" column in the header row.',
            ]);
        }

        return $map;
    }

    /**
     * @param list<ImportedTeamPlayerRowDTO> $rows
     * @return array{
     *     teams_to_create: list<array{name: string, short_name: ?string, country: ?string, players: list<ImportedTeamPlayerRowDTO>}>,
     *     teams_skipped: int
     * }
     *
     * @throws TeamException
     * @throws ValidationException
     */
    private function validateAndGroupRows(array $rows, Tournament $tournament, bool $skipExisting): array
    {
        $errors            = [];
        $existingTeamNames = array_flip($this->teamRepository->getRegisteredTeamNamesInTournament($tournament->id));
        $existingUids      = array_flip($this->teamRepository->getRegisteredGameUidsInTournament($tournament->id));
        $seenUidsInSheet   = [];
        $groupedTeams      = [];
        $skippedTeamKeys   = [];

        $validRoles = array_map(static fn (PlayerRole $r): string => $r->value, PlayerRole::cases());
        $maxPlayers = max(1, (int) ($tournament->max_players_per_team ?: 4));

        foreach ($rows as $row) {
            if ($row->teamName === '') {
                $errors[] = "Row {$row->rowNumber}: team_name is required.";
                continue;
            }
            if (mb_strlen($row->teamName) > self::MAX_TEAM_NAME_LENGTH) {
                $errors[] = "Row {$row->rowNumber}: team_name '{$row->teamName}' exceeds " . self::MAX_TEAM_NAME_LENGTH . ' characters.';
            }
            if ($row->shortName !== null && mb_strlen($row->shortName) > 6) {
                $errors[] = "Row {$row->rowNumber}: short_name '{$row->shortName}' exceeds 6 characters.";
            }
            if ($row->country !== null && mb_strlen($row->country) > 3) {
                $errors[] = "Row {$row->rowNumber}: country '{$row->country}' exceeds 3 characters.";
            }

            $teamKey = mb_strtolower($row->teamName);

            if (isset($existingTeamNames[$teamKey])) {
                if ($skipExisting) {
                    $skippedTeamKeys[$teamKey] = true;
                    continue;
                }
                $errors[] = "Row {$row->rowNumber}: Squad '{$row->teamName}' is already registered in this tournament.";
                continue;
            }

            if (! isset($groupedTeams[$teamKey])) {
                $groupedTeams[$teamKey] = [
                    'name'       => $row->teamName,
                    'short_name' => $row->shortName,
                    'country'    => $row->country,
                    'players'    => [],
                ];
            }

            if ($row->playerName !== null) {
                if (mb_strlen($row->playerName) > 20) {
                    $errors[] = "Row {$row->rowNumber}: player_name '{$row->playerName}' exceeds 20 characters.";
                }

                if ($row->role !== null && ! in_array($row->role, $validRoles, true)) {
                    $errors[] = "Row {$row->rowNumber}: Invalid role '{$row->role}'. Allowed: " . implode(', ', $validRoles) . '.';
                }

                if ($row->gameUid !== null) {
                    if (! preg_match('/^\d{2,18}$/', $row->gameUid)) {
                        $errors[] = "Row {$row->rowNumber}: game_uid '{$row->gameUid}' must contain 2 to 18 digits.";
                    } else {
                        $uidKey = strtolower($row->gameUid);
                        if (isset($existingUids[$uidKey])) {
                            $errors[] = "Row {$row->rowNumber}: Game UID '{$row->gameUid}' is already registered in this tournament.";
                        } elseif (isset($seenUidsInSheet[$uidKey])) {
                            $errors[] = "Row {$row->rowNumber}: Duplicate Game UID '{$row->gameUid}' in spreadsheet (first seen at row {$seenUidsInSheet[$uidKey]}).";
                        } else {
                            $seenUidsInSheet[$uidKey] = $row->rowNumber;
                        }
                    }
                }

                $groupedTeams[$teamKey]['players'][] = $row;

                if (count($groupedTeams[$teamKey]['players']) > $maxPlayers) {
                    $errors[] = "Row {$row->rowNumber}: Squad '{$row->teamName}' exceeds maximum {$maxPlayers} players per team.";
                }
            } elseif ($row->gameUid !== null) {
                $errors[] = "Row {$row->rowNumber}: player_name is required when game_uid is provided.";
            }
        }

        $teamsToCreate  = array_values($groupedTeams);
        $currentTeams   = $this->teamRepository->countTournamentTeams($tournament->id);
        $availableSlots = max(0, (int) $tournament->max_teams - $currentTeams);

        if (count($teamsToCreate) > $availableSlots) {
            $errors[] = "Import contains " . count($teamsToCreate) . " new squad(s), but only {$availableSlots} team slot(s) remain (Max {$tournament->max_teams}).";
        }

        if ($teamsToCreate === [] && $skippedTeamKeys === [] && $errors === []) {
            $errors[] = 'No valid squads found to import.';
        }

        if ($errors !== []) {
            $truncated = array_slice($errors, 0, self::MAX_REPORTED_ERRORS);
            if (count($errors) > self::MAX_REPORTED_ERRORS) {
                $remaining   = count($errors) - self::MAX_REPORTED_ERRORS;
                $truncated[] = "...and {$remaining} more error(s).";
            }

            throw ValidationException::withMessages([
                'file' => implode("\n", $truncated),
            ]);
        }

        return [
            'teams_to_create' => $teamsToCreate,
            'teams_skipped'   => count($skippedTeamKeys),
        ];
    }

    private function assertOrganizer(Tournament $tournament, int $userId): void
    {
        if ((int) $tournament->created_by !== $userId) {
            throw new TeamException('Only the tournament organizer can perform this action.', 403);
        }
    }

    private function normalizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_float($value)) {
            if (floor($value) === $value) {
                return sprintf('%.0f', $value);
            }

            return trim((string) $value);
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return trim((string) $value);
    }

    /**
     * @param list<string> $cells
     */
    private function isBlankRow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if ($cell !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param list<string> $cells
     * @param array<string, int> $columnMap
     */
    private function pickCell(array $cells, array $columnMap, string $key): ?string
    {
        if (! isset($columnMap[$key])) {
            return null;
        }

        return $cells[$columnMap[$key]] ?? null;
    }

    /**
     * @param list<string> $cells
     * @param array<string, int> $columnMap
     */
    private function pickNullableCell(array $cells, array $columnMap, string $key): ?string
    {
        $val = $this->pickCell($cells, $columnMap, $key);

        return ($val === null || $val === '') ? null : $val;
    }

    private function uppercaseOrNull(?string $value): ?string
    {
        return $value !== null ? strtoupper($value) : null;
    }

    private function parseRoleValue(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtolower(trim($value));
        if ($normalized === 'in-game leader' || str_starts_with($normalized, 'igl')) {
            return PlayerRole::IGL->value;
        }

        return $normalized;
    }
}

