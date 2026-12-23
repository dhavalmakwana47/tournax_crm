<?php

namespace App\Http\Controllers;

use App\Exceptions\DonationException;
use App\Http\Requests\Public\InitiateDonationRequest;
use App\Http\Requests\Public\VerifyDonationRequest;
use App\Http\Resources\DonationResource;
use App\Services\DonationService;
use App\Services\Seo\SeoService;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class DonationController extends Controller
{
    public function __construct(
        private readonly DonationService $donationService,
        private readonly SeoService $seoService,
    ) {}

    public function show(): Response
    {
        $pageData = $this->donationService->getPageData();

        return Inertia::render('Donate', [
            'presets' => $pageData['presets'],
            'minAmount' => $pageData['minAmount'],
            'maxAmount' => $pageData['maxAmount'],
            'currency' => $pageData['currency'],
            'razorpayConfigured' => $pageData['razorpayConfigured'],
            'summary' => $pageData['summary'],
            'recentSupporters' => DonationResource::collection($pageData['recentSupporters'])->resolve(),
        ])->with('seo', $seo = $this->seoService->forDonate())->withViewData('seo', $seo);
    }

    public function initiate(InitiateDonationRequest $request): JsonResponse
    {
        try {
            $checkoutPayload = $this->donationService->initiate($request->toDTO());

            return response()->json([
                'message' => 'Donation payment order initialized.',
                'data' => $checkoutPayload,
            ]);
        } catch (DonationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function verify(VerifyDonationRequest $request): JsonResponse
    {
        try {
            $donation = $this->donationService->verify($request->toDTO());
            $pageData = $this->donationService->getPageData();

            return response()->json([
                'message' => 'Thank you! Your contribution has been verified.',
                'data' => [
                    'donation' => (new DonationResource($donation))->resolve(),
                    'summary' => $pageData['summary'],
                    'recentSupporters' => DonationResource::collection($pageData['recentSupporters'])->resolve(),
                ],
            ]);
        } catch (DonationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}

