<?php
declare(strict_types=1);
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\RazorpayWebhookService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RazorpayWebhookController extends Controller
{
    public function __construct(
        private readonly RazorpayWebhookService $webhookService,
    ) {}

    public function handle(Request $request): Response
    {
        $result = $this->webhookService->process(
            rawBody: $request->getContent(),
            signature: (string) $request->header('X-Razorpay-Signature', ''),
            eventIdHeader: $request->header('X-Razorpay-Event-Id'),
        );

        return response($result['body'], $result['status']);
    }
}
