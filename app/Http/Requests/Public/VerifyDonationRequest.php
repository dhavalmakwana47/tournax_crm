<?php

namespace App\Http\Requests\Public;

use App\DTOs\VerifyDonationDTO;
use Illuminate\Foundation\Http\FormRequest;

class VerifyDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'razorpay_order_id.required' => 'Razorpay order reference is missing.',
            'razorpay_payment_id.required' => 'Razorpay payment reference is missing.',
            'razorpay_signature.required' => 'Razorpay verification signature is missing.',
        ];
    }

    public function attributes(): array
    {
        return [
            'razorpay_order_id' => 'Razorpay order ID',
            'razorpay_payment_id' => 'Razorpay payment ID',
            'razorpay_signature' => 'Razorpay signature',
        ];
    }

    public function toDTO(): VerifyDonationDTO
    {
        $validated = $this->validated();

        return new VerifyDonationDTO(
            razorpayOrderId: (string) $validated['razorpay_order_id'],
            razorpayPaymentId: (string) $validated['razorpay_payment_id'],
            razorpaySignature: (string) $validated['razorpay_signature'],
        );
    }
}

