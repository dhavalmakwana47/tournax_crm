<?php

declare(strict_types=1);

namespace App\Http\Requests\Player;

use App\Enums\MatchSubmissionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitMatchProofRequest extends FormRequest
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
        return [
            'match_id'      => ['required', 'integer', 'min:1'],
            'team_id'       => ['required', 'integer', 'min:1'],
            'type'          => ['required', 'string', Rule::enum(MatchSubmissionType::class)],
            'claimed_rank'  => ['nullable', 'integer', 'min:1', 'max:100'],
            'claimed_kills' => ['nullable', 'integer', 'min:0', 'max:200'],
            'reason'        => ['required_if:type,dispute', 'nullable', 'string', 'max:1000'],
            'images'        => ['required', 'array', 'min:1', 'max:4'],
            'images.*'      => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'images.required'     => 'Please upload at least 1 scoreboard screenshot.',
            'images.max'          => 'You can upload up to 4 screenshots per submission.',
            'images.*.image'      => 'Every uploaded file must be a valid image.',
            'images.*.mimes'      => 'Only JPG, JPEG, PNG, and WEBP screenshots are supported.',
            'images.*.max'        => 'Each screenshot must not exceed 500 KB.',
            'reason.required_if'  => 'Please explain what is wrong with the score or kills when flagging a dispute.',
            'reason.max'          => 'Dispute details cannot exceed 1000 characters.',
            'claimed_rank.min'    => 'Claimed placement rank must be at least 1.',
            'claimed_rank.max'    => 'Claimed placement rank cannot exceed 100.',
            'claimed_kills.min'   => 'Claimed squad kills cannot be negative.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'match_id'      => 'match',
            'team_id'       => 'team',
            'type'          => 'submission type',
            'claimed_rank'  => 'claimed placement rank',
            'claimed_kills' => 'claimed squad kills',
            'reason'        => 'dispute reason',
            'images'        => 'scoreboard screenshots',
            'images.*'      => 'scoreboard screenshot',
        ];
    }
}

