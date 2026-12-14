<?php

namespace App\Services;

use App\DTOs\InitiateDonationDTO;
use App\DTOs\VerifyDonationDTO;
use App\Enums\DonationStatus;
use App\Exceptions\DonationException;
use App\Models\Donation;
use App\Repositories\Contracts\DonationRepositoryInterface;
use App\Services\Contracts\RazorpayGatewayInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class DonationService
{
    public function __construct(
        private readonly DonationRepositoryInterface $donations,
    ) {}

    public function getPageData(): array
    {
        return [
            'presets' => array_values((array) config('donations.presets', [])),
            'minAmount' => (int) config('donations.min_amount', 1),
            'maxAmount' => (int) config('donations.max_amount', 1000),
            'currency' => (string) config('donations.currency', 'INR'),
            'razorpayConfigured' => $this->isRazorpayConfigured(),
            'summary' => $this->donations->getPaidSummary(),
            'recentSupporters' => $this->donations->getRecentPublicSupporters(12),
        ];
    }

    public function initiate(InitiateDonationDTO $dto): array
    {
        $minAmount = (int) config('donations.min_amount', 1);
        $maxAmount = (int) config('donations.max_amount', 1000);

        if ($dto->amount < $minAmount || $dto->amount > $maxAmount) {
            throw DonationException::amountOutOfBounds($minAmount, $maxAmount);
        }

        $currency = (string) config('donations.currency', 'INR');
        $receiptRef = 'DON_' . strtoupper(Str::random(10));

        try {
            $razorpay = $this->resolveRazorpay();
            $order = $razorpay->createOrder((float) $dto->amount, $currency, $receiptRef);
        } catch (Throwable $e) {
            Log::warning('Donation order creation failed.', [
                'email' => $dto->donorEmail,
                'amount' => $dto->amount,
                'error' => $e->getMessage(),
            ]);

            throw DonationException::orderCreationFailed($e->getMessage());
        }

        $orderId = (string) ($order['id'] ?? '');
        if ($orderId === '') {
            throw DonationException::orderCreationFailed('Gateway did not return a valid order ID.');
        }

        $donation = $this->donations->create([
            'user_id' => $dto->userId,
            'donor_name' => $dto->donorName,
            'donor_email' => $dto->donorEmail,
            'donor_phone' => $dto->donorPhone,
            'amount' => $dto->amount,
            'currency' => $currency,
            'message' => $dto->message,
            'is_anonymous' => $dto->isAnonymous,
            'accepted_terms' => $dto->acceptedTerms,
            'status' => DonationStatus::Pending,
            'razorpay_order_id' => $orderId,
        ]);

        return [
            'donation_id' => $donation->id,
            'order_id' => $orderId,
            'amount' => (int) ($order['amount'] ?? ($dto->amount * 100)),
            'currency' => (string) ($order['currency'] ?? $currency),
            'key' => (string) config('services.razorpay.key_id'),
            'name' => config('app.name', 'TournaX'),
            'description' => 'Support TournaX Community Esports',
            'prefill' => array_filter([
                'name' => $dto->donorName,
                'email' => $dto->donorEmail,
                'contact' => $dto->donorPhone,
            ]),
        ];
    }

    public function verify(VerifyDonationDTO $dto): Donation
    {
        $donation = $this->donations->findByRazorpayOrderId($dto->razorpayOrderId);

        if (! $donation) {
            throw DonationException::notFound($dto->razorpayOrderId);
        }

        if ($donation->status === DonationStatus::Paid) {
            return $donation;
        }

        try {
            $isValid = $this->resolveRazorpay()->verifyOrderSignature(
                $dto->razorpayOrderId,
                $dto->razorpayPaymentId,
                $dto->razorpaySignature,
            );
        } catch (Throwable $e) {
            Log::warning('Donation signature verification threw exception.', [
                'order_id' => $dto->razorpayOrderId,
                'error' => $e->getMessage(),
            ]);

            $this->donations->markFailed($donation, $e->getMessage());

            throw DonationException::signatureVerificationFailed();
        }

        if (! $isValid) {
            $this->donations->markFailed($donation, 'Invalid Razorpay signature.');

            throw DonationException::signatureVerificationFailed();
        }

        return DB::transaction(function () use ($donation, $dto): Donation {
            $receiptNumber = $this->generateReceiptNumber($donation->id);

            return $this->donations->markPaid(
                $donation,
                $dto->razorpayPaymentId,
                $dto->razorpaySignature,
                $receiptNumber,
            );
        });
    }

    private function resolveRazorpay(): RazorpayGatewayInterface
    {
        return app(RazorpayGatewayInterface::class);
    }

    private function isRazorpayConfigured(): bool
    {
        return filled(config('services.razorpay.key_id'))
            && filled(config('services.razorpay.key_secret'));
    }

    private function generateReceiptNumber(int $donationId): string
    {
        return sprintf('TNX-DON-%s-%05d', now()->format('Ymd'), $donationId);
    }
}
