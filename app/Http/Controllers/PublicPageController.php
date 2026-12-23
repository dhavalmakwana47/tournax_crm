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
            ->with('seo', $seo = $this->seoService->forHome())->withViewData('seo', $seo);
    }

    public function features(): InertiaResponse
    {
        return Inertia::render('Features')
            ->with('seo', $seo = $this->seoService->forFeatures())->withViewData('seo', $seo);
    }

    public function faq(): InertiaResponse
    {
        return Inertia::render('FAQ')
            ->with('seo', $seo = $this->seoService->forFaq())->withViewData('seo', $seo);
    }

    public function downloadBeta(): InertiaResponse
    {
        return Inertia::render('DownloadBeta')
            ->with('seo', $seo = $this->seoService->forDownloadBeta())->withViewData('seo', $seo);
    }

    public function privacyPolicy(): InertiaResponse
    {
        return Inertia::render('PrivacyPolicy')
            ->with('seo', $seo = $this->seoService->forPrivacyPolicy())->withViewData('seo', $seo);
    }
}

