<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\CreatePointSystemDTO;
use App\Models\PointSystem;
use App\Repositories\Contracts\PointSystemRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PointSystemRepository implements PointSystemRepositoryInterface
{
    public function create(CreatePointSystemDTO $dto): PointSystem
    {
        return DB::transaction(function () use ($dto): PointSystem {
            $pointSystem = PointSystem::create([
                'group_id'    => $dto->groupId,
                'name'        => $dto->name,
                'code'        => $dto->code,
                'kill_point'  => $dto->killPoint,
                'description' => $dto->description,
                'is_default'  => $dto->isDefault,
                'status'      => $dto->status,
            ]);

            foreach ($dto->rules as $rule) {
                $pointSystem->rules()->create([
                    'placement'        => (int) $rule['placement'],
                    'placement_points' => (float) $rule['placement_points'],
                ]);
            }

            return $pointSystem->refresh()->load('rules');
        });
    }

    public function getByGroupOrDefaults(?int $groupId): Collection
    {
        return PointSystem::with('rules')
            ->where(function ($query) use ($groupId) {
                if ($groupId !== null) {
                    $query->where('group_id', $groupId);
                } else {
                    $query->whereNull('group_id');
                }
            })
            ->orWhere(function ($query) {
                $query->whereNull('group_id')->where('is_default', true);
            })
            ->get();
    }

    public function getGlobalDefaults(): Collection
    {
        return PointSystem::with('rules')
            ->whereNull('group_id')
            ->where('status', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
    }

    public function findByGroup(int $groupId): ?PointSystem
    {
        return PointSystem::with('rules')
            ->where('group_id', $groupId)
            ->orderByDesc('status')
            ->orderBy('id')
            ->first();
    }

    public function findById(int $pointSystemId): PointSystem
    {
        return PointSystem::with('rules')->findOrFail($pointSystemId);
    }

    public function update(PointSystem $pointSystem, array $data): PointSystem
    {
        return DB::transaction(function () use ($pointSystem, $data): PointSystem {
            $pointSystem->update(array_filter([
                'group_id'    => $data['group_id'] ?? null,
                'name'        => $data['name'] ?? null,
                'code'        => $data['code'] ?? null,
                'kill_point'  => isset($data['kill_point']) ? (float) $data['kill_point'] : null,
                'description' => $data['description'] ?? null,
                'is_default'  => isset($data['is_default']) ? (bool) $data['is_default'] : null,
                'status'      => isset($data['status']) ? (bool) $data['status'] : null,
            ], fn ($v) => $v !== null));

            if (isset($data['rules'])) {
                $pointSystem->rules()->delete();
                foreach ($data['rules'] as $rule) {
                    $pointSystem->rules()->create([
                        'placement'        => (int) $rule['placement'],
                        'placement_points' => (float) $rule['placement_points'],
                    ]);
                }
            }

            return $pointSystem->refresh()->load('rules');
        });
    }

    public function delete(PointSystem $pointSystem): void
    {
        $pointSystem->delete();
    }
}
