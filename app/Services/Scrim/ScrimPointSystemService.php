<?php

declare(strict_types=1);

namespace App\Services\Scrim;

use App\Exceptions\PointSystemException;
use App\Exceptions\ScrimException;
use App\Models\PointSystem;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Services\PlanQuotaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ScrimPointSystemService
{
    public function __construct(
        private readonly PlanQuotaService $planQuotaService,
    ) {}

    /**
     * Create a series-owned custom point system and optionally assign it.
     *
     * @param  array{
     *     name: string,
     *     code?: string|null,
     *     kill_point: float|int,
     *     description?: string|null,
     *     rules: list<array{placement: int, placement_points: float|int}>,
     *     assign_to?: string|null,
     *     session_id?: int|null
     * }  $data
     */
    public function create(ScrimSeries $series, array $data): PointSystem
    {
        $this->assertCanCustomize((int) $series->created_by);

        return DB::transaction(function () use ($series, $data): PointSystem {
            $pointSystem = $this->persistNew($series, $data);
            $this->assign($series, $pointSystem, $data['assign_to'] ?? 'series', isset($data['session_id']) ? (int) $data['session_id'] : null);

            return $pointSystem->load('rules');
        });
    }

    /**
     * Update a series-owned point system. Globals / tournament systems are rejected.
     *
     * @param  array{
     *     name?: string,
     *     code?: string|null,
     *     kill_point?: float|int,
     *     description?: string|null,
     *     rules?: list<array{placement: int, placement_points: float|int}>
     * }  $data
     */
    public function update(ScrimSeries $series, PointSystem $pointSystem, array $data): PointSystem
    {
        $this->assertCanCustomize((int) $series->created_by);
        $this->assertOwnedBySeries($series, $pointSystem);

        return DB::transaction(function () use ($pointSystem, $data): PointSystem {
            $pointSystem->update([
                'name' => $data['name'] ?? $pointSystem->name,
                'code' => $data['code'] ?? $pointSystem->code,
                'kill_point' => array_key_exists('kill_point', $data)
                    ? (float) $data['kill_point']
                    : $pointSystem->kill_point,
                'description' => array_key_exists('description', $data)
                    ? $data['description']
                    : $pointSystem->description,
                'status' => true,
                'is_default' => false,
            ]);

            if (isset($data['rules']) && is_array($data['rules'])) {
                $pointSystem->rules()->delete();
                foreach ($data['rules'] as $rule) {
                    $pointSystem->rules()->create([
                        'placement' => (int) $rule['placement'],
                        'placement_points' => (float) $rule['placement_points'],
                    ]);
                }
            }

            return $pointSystem->refresh()->load('rules');
        });
    }

    /**
     * Ensure the series (or session) has an editable series-owned copy.
     * Clones from a template / current selection when needed.
     */
    public function ensureEditable(
        ScrimSeries $series,
        ?PointSystem $source = null,
        string $assignTo = 'series',
        ?int $sessionId = null,
    ): PointSystem {
        $this->assertCanCustomize((int) $series->created_by);

        return DB::transaction(function () use ($series, $source, $assignTo, $sessionId): PointSystem {
            if ($source !== null && (int) $source->scrim_series_id === (int) $series->id) {
                $this->assign($series, $source, $assignTo, $sessionId);

                return $source->loadMissing('rules');
            }

            $template = $source?->loadMissing('rules');
            $pointSystem = $this->persistNew($series, [
                'name' => $template?->name ? $template->name.' (Custom)' : ($series->name.' Points'),
                'code' => null,
                'kill_point' => $template?->kill_point ?? 1,
                'description' => $template?->description,
                'rules' => $template
                    ? $template->rules->map(static fn ($r): array => [
                        'placement' => (int) $r->placement,
                        'placement_points' => (float) $r->placement_points,
                    ])->all()
                    : $this->defaultRules(),
            ]);

            $this->assign($series, $pointSystem, $assignTo, $sessionId);

            return $pointSystem->load('rules');
        });
    }

    private function persistNew(ScrimSeries $series, array $data): PointSystem
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new ScrimException('Point system name is required.');
        }

        $rules = $data['rules'] ?? [];
        if (! is_array($rules) || $rules === []) {
            throw new ScrimException('At least one placement rule is required.');
        }

        $code = trim((string) ($data['code'] ?? ''));
        if ($code === '') {
            $code = Str::slug($name, '_');
        }
        $code = Str::limit($code !== '' ? $code : 'custom_points', 50, '');

        $pointSystem = PointSystem::create([
            'group_id' => null,
            'scrim_series_id' => $series->id,
            'name' => Str::limit($name, 100, ''),
            'code' => $code,
            'kill_point' => (float) ($data['kill_point'] ?? 1),
            'description' => $data['description'] ?? null,
            'is_default' => false,
            'status' => true,
        ]);

        foreach ($rules as $rule) {
            $pointSystem->rules()->create([
                'placement' => (int) $rule['placement'],
                'placement_points' => (float) $rule['placement_points'],
            ]);
        }

        return $pointSystem;
    }

    private function assign(ScrimSeries $series, PointSystem $pointSystem, string $assignTo, ?int $sessionId): void
    {
        if ($assignTo === 'none') {
            return;
        }

        if ($assignTo === 'session' || $assignTo === 'both') {
            if ($sessionId === null) {
                throw new ScrimException('Session is required to assign a point system.');
            }

            $session = ScrimSession::query()
                ->where('scrim_series_id', $series->id)
                ->findOrFail($sessionId);

            $session->update(['points_system_id' => $pointSystem->id]);
        }

        if ($assignTo === 'series' || $assignTo === 'both') {
            $series->update(['points_system_id' => $pointSystem->id]);
        }
    }

    private function assertOwnedBySeries(ScrimSeries $series, PointSystem $pointSystem): void
    {
        if ((int) $pointSystem->scrim_series_id !== (int) $series->id) {
            throw new PointSystemException(
                'Only custom point systems for this scrim series can be edited. Customize a copy first.',
                422,
                true,
            );
        }
    }

    private function assertCanCustomize(int $organizerId): void
    {
        $this->planQuotaService->assertFeatureEnabled(
            $organizerId,
            'allow_custom_point_system',
            'Customizing point systems',
        );
    }

    /**
     * @return list<array{placement: int, placement_points: float}>
     */
    private function defaultRules(): array
    {
        return [
            ['placement' => 1, 'placement_points' => 10.0],
            ['placement' => 2, 'placement_points' => 6.0],
            ['placement' => 3, 'placement_points' => 5.0],
            ['placement' => 4, 'placement_points' => 4.0],
            ['placement' => 5, 'placement_points' => 3.0],
            ['placement' => 6, 'placement_points' => 2.0],
            ['placement' => 7, 'placement_points' => 1.0],
            ['placement' => 8, 'placement_points' => 1.0],
        ];
    }
}
