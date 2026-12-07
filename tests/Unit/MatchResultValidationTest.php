<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\Tournament\SubmitMatchResultsRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class MatchResultValidationTest extends TestCase
{
    public function test_request_rejects_when_player_kills_sum_exceeds_squad_kills(): void
    {
        $payload = [
            'match_id' => 1,
            'results'  => [
                [
                    'team_id' => 10,
                    'rank'    => 1,
                    'kills'   => 1,
                    'players' => [
                        ['player_id' => 101, 'kills' => 1, 'damage' => 180],
                        ['player_id' => 102, 'kills' => 1, 'damage' => 210],
                    ],
                ],
            ],
        ];

        $validator = $this->makeValidator($payload);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('results.0.kills', $validator->errors()->toArray());
        $this->assertSame(
            'Total player kills (2) cannot exceed squad kills (1).',
            $validator->errors()->first('results.0.kills')
        );
    }

    public function test_request_allows_player_kills_sum_less_than_or_equal_to_squad_kills(): void
    {
        $exactPayload = [
            'match_id' => 1,
            'results'  => [
                [
                    'team_id' => 10,
                    'rank'    => 1,
                    'kills'   => 2,
                    'players' => [
                        ['player_id' => 101, 'kills' => 1, 'damage' => 180],
                        ['player_id' => 102, 'kills' => 1, 'damage' => 210],
                    ],
                ],
            ],
        ];

        $this->assertFalse($this->makeValidator($exactPayload)->fails());

        $underPayload = [
            'match_id' => 1,
            'results'  => [
                [
                    'team_id' => 10,
                    'rank'    => 1,
                    'kills'   => 4,
                    'players' => [
                        ['player_id' => 101, 'kills' => 1, 'damage' => 180],
                        ['player_id' => 102, 'kills' => 1, 'damage' => 210],
                    ],
                ],
            ],
        ];

        $this->assertFalse($this->makeValidator($underPayload)->fails());
    }

    public function test_request_rejects_duplicate_player_ids_in_same_squad(): void
    {
        $payload = [
            'match_id' => 1,
            'results'  => [
                [
                    'team_id' => 10,
                    'rank'    => 1,
                    'kills'   => 2,
                    'players' => [
                        ['player_id' => 101, 'kills' => 1],
                        ['player_id' => 101, 'kills' => 1],
                    ],
                ],
            ],
        ];

        $validator = $this->makeValidator($payload);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('results.0.players', $validator->errors()->toArray());
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function makeValidator(array $payload): \Illuminate\Contracts\Validation\Validator
    {
        $request = SubmitMatchResultsRequest::create('/organizer/matches/results', 'POST', $payload);
        $rules   = $request->rules();

        foreach ($rules as $field => $fieldRules) {
            $rules[$field] = array_values(array_filter(
                $fieldRules,
                static fn ($rule): bool => ! (is_string($rule) && str_starts_with($rule, 'exists:'))
            ));
        }

        $validator = Validator::make($payload, $rules);
        $request->withValidator($validator);

        return $validator;
    }
}

