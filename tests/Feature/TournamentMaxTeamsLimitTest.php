<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Requests\Tournament\CreateTournamentRequest;
use App\Http\Requests\Tournament\UpdateTournamentRequest;
use App\Http\Requests\Tournament\UpdateWebTournamentRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class TournamentMaxTeamsLimitTest extends TestCase
{
    public function test_create_and_update_tournament_requests_allow_up_to_10000_teams(): void
    {
        $createRules = ['max_teams' => (new CreateTournamentRequest())->rules()['max_teams']];
        $updateApiRules = ['max_teams' => (new UpdateTournamentRequest())->rules()['max_teams']];
        $updateWebRules = ['max_teams' => (new UpdateWebTournamentRequest())->rules()['max_teams']];

        foreach ([$createRules, $updateApiRules, $updateWebRules] as $rules) {
            $this->assertFalse(Validator::make(['max_teams' => 2], $rules)->fails());
            $this->assertFalse(Validator::make(['max_teams' => 10000], $rules)->fails());
            $this->assertTrue(Validator::make(['max_teams' => 1], $rules)->fails());
            $this->assertTrue(Validator::make(['max_teams' => 10001], $rules)->fails());
        }
    }
}

