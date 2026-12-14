<?php

namespace App\Http\Requests\Public;

use App\DTOs\InitiateDonationDTO;
use Illuminate\Foundation\Http\FormRequest;

class InitiateDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $minAmount = (int) config('donations.min_amount', 1);
        $maxAmount = (int) config('donations.max_amount', 1000);

        return [
            'donor_name' => ['required', 'string', 'min:2', 'max:120'],
            'donor_email' => ['required', 'email', 'max:160'],
            'donor_phone' => ['nullable', 'string', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'amount' => ['required', 'integer', "min:{$minAmount}", "max:{$maxAmount}"],
            'message' => ['nullable', 'string', 'max:500'],
            'is_anonymous' => ['sometimes', 'boolean'],
            'accepted_terms' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        $minAmount = (int) config('donations.min_amount', 1);
        $maxAmount = (int) config('donations.max_amount', 1000);

        return [
            'donor_name.required' => 'Please enter your full name or gamer tag for the donation receipt.',
            'donor_email.required' => 'Please provide a valid email address for receipt delivery.',
            'donor_email.email' => 'Please enter a valid email address.',
            'donor_phone.regex' => 'Please enter a valid phone number (digits, +, spaces, or hyphens only).',
            'amount.required' => 'Please choose a preset amount or enter a custom contribution.',
            'amount.integer' => 'Contribution amount must be a whole number in INR.',
            'amount.min' => "Minimum community contribution is ₹{$minAmount}.",
            'amount.max' => "Maximum single contribution via web checkout is ₹{$maxAmount}.",
            'accepted_terms.accepted' => 'Please confirm the voluntary community contribution acknowledgment.',
        ];
    }

    public function attributes(): array
    {
        return [
            'donor_name' => 'full name',
            'donor_email' => 'email address',
            'donor_phone' => 'phone number',
            'amount' => 'donation amount',
            'message' => 'support message',
            'is_anonymous' => 'anonymous listing',
            'accepted_terms' => 'contribution acknowledgment',
        ];
    }

    public function toDTO(): InitiateDonationDTO
    {
        $validated = $this->validated();

        return new InitiateDonationDTO(
            userId: $this->user()?->id,
            donorName: trim((string) $validated['donor_name']),
            donorEmail: trim((string) $validated['donor_email']),
            donorPhone: isset($validated['donor_phone']) && trim((string) $validated['donor_phone']) !== ''
                ? trim((string) $validated['donor_phone'])
                : null,
            amount: (int) $validated['amount'],
            message: isset($validated['message']) && trim((string) $validated['message']) !== ''
                ? trim((string) $validated['message'])
                : null,
            isAnonymous: (bool) ($validated['is_anonymous'] ?? false),
            acceptedTerms: true,
        );
    }
}

