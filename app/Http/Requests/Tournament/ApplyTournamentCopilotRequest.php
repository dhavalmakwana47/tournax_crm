<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\PlayerRole;
use App\Enums\StageType;
use Illuminate\Validation\Rules\Enum;

class ApplyTournamentCopilotRequest extends CreateTournamentRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'stages_blueprint' => ['required', 'array', 'min:1', 'max:8'],
            'stages_blueprint.*.name' => ['required', 'string', 'max:100'],
            'stages_blueprint.*.stage_type' => ['required', new Enum(StageType::class)],
            'stages_blueprint.*.order' => ['required', 'integer', 'min:1', 'max:20'],
            'stages_blueprint.*.rounds' => ['required', 'array', 'min:1', 'max:8'],
            'stages_blueprint.*.rounds.*.name' => ['required', 'string', 'max:100'],
            'stages_blueprint.*.rounds.*.round_number' => ['required', 'integer', 'min:1', 'max:30'],
            'stages_blueprint.*.rounds.*.number_of_groups' => ['required', 'integer', 'min:1', 'max:32'],
            'stages_blueprint.*.rounds.*.matches_per_group' => ['nullable', 'integer', 'min:1', 'max:12'],
            'stages_blueprint.*.rounds.*.groups' => ['nullable', 'array', 'max:32'],
            'stages_blueprint.*.rounds.*.groups.*.name' => ['required_with:stages_blueprint.*.rounds.*.groups', 'string', 'max:40'],
            'stages_blueprint.*.rounds.*.groups.*.display_order' => ['nullable', 'integer', 'min:1', 'max:32'],
            'point_system' => ['required', 'array'],
            'point_system.name' => ['required', 'string', 'max:100'],
            'point_system.kill_point' => ['required', 'numeric', 'min:0', 'max:100'],
            'point_system.placement_points' => ['required', 'array', 'min:1'],
            'point_system.placement_points.*' => ['integer', 'min:0', 'max:1000'],
            'teams_seed' => ['nullable', 'array', 'max:128'],
            'teams_seed.*.name' => ['required', 'string', 'max:40'],
            'teams_seed.*.short_name' => ['nullable', 'string', 'max:6'],
            'teams_seed.*.group_name' => ['nullable', 'string', 'max:40'],
            'teams_seed.*.stage_order' => ['nullable', 'integer', 'min:1', 'max:20'],
            'teams_seed.*.round_number' => ['nullable', 'integer', 'min:1', 'max:30'],
            'teams_seed.*.seed' => ['nullable', 'integer', 'min:1', 'max:100'],
            'teams_seed.*.players' => ['nullable', 'array', 'max:6'],
            'teams_seed.*.players.*.name' => ['required', 'string', 'max:20'],
            'teams_seed.*.players.*.game_uid' => ['nullable', 'string', 'regex:/^\d{2,18}$/'],
            'teams_seed.*.players.*.role' => ['nullable', new Enum(PlayerRole::class)],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'stages_blueprint.required' => 'Generate a stage blueprint before launching with auto-create.',
            'point_system.required' => 'A point system is required when launching from the copilot blueprint.',
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'stages_blueprint' => 'stage blueprint',
            'stages_blueprint.*.name' => 'stage name',
            'stages_blueprint.*.stage_type' => 'stage type',
            'stages_blueprint.*.rounds' => 'rounds',
            'point_system.name' => 'point system name',
            'point_system.kill_point' => 'kill point',
            'point_system.placement_points' => 'placement points',
            'teams_seed' => 'seeded teams',
            'teams_seed.*.name' => 'team name',
            'teams_seed.*.players.*.name' => 'player name',
        ];
    }
}
