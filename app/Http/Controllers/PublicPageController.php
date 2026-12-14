<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Seo\SeoService;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PublicPageController extends Controller
{
    public function __construct(
        private readonly SeoService $seoService,
    ) {}

    public function home(): InertiaResponse
    {
        return Inertia::render('Welcome')
            ->withViewData('seo', $this->seoService->forHome());
    }

    public function features(): InertiaResponse
    {
        return Inertia::render('Features')
            ->withViewData('seo', $this->seoService->forFeatures());
    }

    public function faq(): InertiaResponse
    {
        return Inertia::render('FAQ')
            ->withViewData('seo', $this->seoService->forFaq());
    }

    public function downloadBeta(): InertiaResponse
    {
        return Inertia::render('DownloadBeta')
            ->withViewData('seo', $this->seoService->forDownloadBeta());
    }

    public function privacyPolicy(): InertiaResponse
    {
        return Inertia::render('PrivacyPolicy')
            ->withViewData('seo', $this->seoService->forPrivacyPolicy());
    }
}

