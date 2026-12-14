<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Repositories\Contracts\DonationRepositoryInterface;
use App\Services\Contracts\RazorpayGatewayInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class DonateTest extends TestCase
{
    public function test_donate_page_renders_presets_summary_and_seo_tags(): void
    {
        $donationRepo = Mockery::mock(DonationRepositoryInterface::class);
        $donationRepo->shouldReceive('getPaidSummary')
            ->once()
            ->andReturn(['supporters_count' => 3, 'total_raised' => 1797]);

        $supporter = new Donation([
            'donor_name' => 'Aarav',
            'amount' => 499,
            'currency' => 'INR',
            'message' => 'GG squads!',
            'is_anonymous' => false,
            'status' => DonationStatus::Paid,
            'receipt_number' => 'TNX-DON-20261214-00001',
        ]);
        $supporter->id = 1;
        $supporter->paid_at = now();

        $donationRepo->shouldReceive('getRecentPublicSupporters')
            ->once()
            ->with(12)
            ->andReturn(new Collection([$supporter]));

        $this->app->instance(DonationRepositoryInterface::class, $donationRepo);

        $this->get('/donate')
            ->assertOk()
            ->assertSee('Support &amp; Donate to TournaX', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('/donate', false);
    }

    public function test_donate_initiate_validates_required_donor_info_and_amount_bounds(): void
    {
        $this->postJson('/donate/initiate', [
            'donor_name' => '',
            'donor_email' => 'not-an-email',
            'amount' => 0,
            'accepted_terms' => false,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'donor_name',
                'donor_email',
                'amount',
                'accepted_terms',
            ]);

        $this->postJson('/donate/initiate', [
            'donor_name' => 'Test User',
            'donor_email' => 'test@example.com',
            'amount' => 1001,
            'accepted_terms' => true,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);
    }

    public function test_donate_initiate_creates_pending_donation_and_razorpay_order_for_custom_amount(): void
    {
        config()->set('services.razorpay.key_id', 'rzp_test_key123');
        config()->set('services.razorpay.key_secret', 'rzp_test_secret123');

        $razorpay = Mockery::mock(RazorpayGatewayInterface::class);
        $razorpay->shouldReceive('createOrder')
            ->once()
            ->with(750.0, 'INR', Mockery::type('string'))
            ->andReturn([
                'id' => 'order_donate_750',
                'amount' => 75000,
                'currency' => 'INR',
            ]);
        $this->app->instance(RazorpayGatewayInterface::class, $razorpay);

        $createdDonation = new Donation([
            'donor_name' => 'SoulMortal',
            'donor_email' => 'mortal@example.com',
            'amount' => 750,
            'currency' => 'INR',
            'status' => DonationStatus::Pending,
            'razorpay_order_id' => 'order_donate_750',
        ]);
        $createdDonation->id = 42;

        $donationRepo = Mockery::mock(DonationRepositoryInterface::class);
        $donationRepo->shouldReceive('create')
            ->once()
            ->with(Mockery::on(static fn (array $attrs): bool => $attrs['amount'] === 750
                && $attrs['donor_name'] === 'SoulMortal'
                && $attrs['donor_email'] === 'mortal@example.com'
                && $attrs['razorpay_order_id'] === 'order_donate_750'
                && $attrs['status'] === DonationStatus::Pending))
            ->andReturn($createdDonation);
        $this->app->instance(DonationRepositoryInterface::class, $donationRepo);

        $this->postJson('/donate/initiate', [
            'donor_name' => 'SoulMortal',
            'donor_email' => 'mortal@example.com',
            'donor_phone' => '+91 9876543210',
            'amount' => 750,
            'message' => 'Keep scrims rolling!',
            'is_anonymous' => false,
            'accepted_terms' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.order_id', 'order_donate_750')
            ->assertJsonPath('data.amount', 75000)
            ->assertJsonPath('data.currency', 'INR')
            ->assertJsonPath('data.key', 'rzp_test_key123')
            ->assertJsonPath('data.donation_id', 42);
    }

    public function test_donate_verify_marks_donation_paid_and_returns_receipt(): void
    {
        $pending = new Donation([
            'donor_name' => 'ScoutOP',
            'donor_email' => 'scout@example.com',
            'amount' => 999,
            'currency' => 'INR',
            'is_anonymous' => true,
            'status' => DonationStatus::Pending,
            'razorpay_order_id' => 'order_verify_999',
        ]);
        $pending->id = 7;

        $paid = clone $pending;
        $paid->status = DonationStatus::Paid;
        $paid->razorpay_payment_id = 'pay_verify_999';
        $paid->receipt_number = 'TNX-DON-20261214-00007';
        $paid->paid_at = now();

        $razorpay = Mockery::mock(RazorpayGatewayInterface::class);
        $razorpay->shouldReceive('verifyOrderSignature')
            ->once()
            ->with('order_verify_999', 'pay_verify_999', 'sig_valid_999')
            ->andReturn(true);
        $this->app->instance(RazorpayGatewayInterface::class, $razorpay);

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(static fn (callable $callback) => $callback());

        $donationRepo = Mockery::mock(DonationRepositoryInterface::class);
        $donationRepo->shouldReceive('findByRazorpayOrderId')
            ->once()
            ->with('order_verify_999')
            ->andReturn($pending);
        $donationRepo->shouldReceive('markPaid')
            ->once()
            ->with($pending, 'pay_verify_999', 'sig_valid_999', Mockery::pattern('/^TNX-DON-\d{8}-00007$/'))
            ->andReturn($paid);
        $donationRepo->shouldReceive('getPaidSummary')
            ->once()
            ->andReturn(['supporters_count' => 1, 'total_raised' => 999]);
        $donationRepo->shouldReceive('getRecentPublicSupporters')
            ->once()
            ->with(12)
            ->andReturn(new Collection([$paid]));
        $this->app->instance(DonationRepositoryInterface::class, $donationRepo);

        $this->postJson('/donate/verify', [
            'razorpay_order_id' => 'order_verify_999',
            'razorpay_payment_id' => 'pay_verify_999',
            'razorpay_signature' => 'sig_valid_999',
        ])
            ->assertOk()
            ->assertJsonPath('data.donation.donor_name', 'Anonymous Supporter')
            ->assertJsonPath('data.donation.amount', 999)
            ->assertJsonPath('data.donation.status', 'paid')
            ->assertJsonPath('data.summary.total_raised', 999);
    }

    public function test_donate_verify_rejects_invalid_razorpay_signature(): void
    {
        $pending = new Donation([
            'donor_name' => 'Tester',
            'donor_email' => 'tester@example.com',
            'amount' => 299,
            'currency' => 'INR',
            'status' => DonationStatus::Pending,
            'razorpay_order_id' => 'order_bad_sig',
        ]);
        $pending->id = 8;

        $razorpay = Mockery::mock(RazorpayGatewayInterface::class);
        $razorpay->shouldReceive('verifyOrderSignature')
            ->once()
            ->with('order_bad_sig', 'pay_bad', 'sig_invalid')
            ->andReturn(false);
        $this->app->instance(RazorpayGatewayInterface::class, $razorpay);

        $donationRepo = Mockery::mock(DonationRepositoryInterface::class);
        $donationRepo->shouldReceive('findByRazorpayOrderId')
            ->once()
            ->with('order_bad_sig')
            ->andReturn($pending);
        $donationRepo->shouldReceive('markFailed')
            ->once()
            ->with($pending, 'Invalid Razorpay signature.')
            ->andReturn($pending);
        $this->app->instance(DonationRepositoryInterface::class, $donationRepo);

        $this->postJson('/donate/verify', [
            'razorpay_order_id' => 'order_bad_sig',
            'razorpay_payment_id' => 'pay_bad',
            'razorpay_signature' => 'sig_invalid',
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Razorpay payment signature verification failed.');
    }
}
