<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\Tournament\PublicTournamentResource;
use App\Services\PublicScrimService;
use App\Services\PublicTournamentService;
use App\Services\Seo\SeoService;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PublicPageController extends Controller
{
    private const HOME_RECENT_TOURNAMENTS_LIMIT = 5;
    private const HOME_RECENT_SCRIMS_LIMIT = 2;

    public function __construct(
        private readonly SeoService $seoService,
        private readonly PublicTournamentService $publicTournamentService,
        private readonly PublicScrimService $publicScrimService,
    ) {}

    public function home(): InertiaResponse
    {
        $recentTournaments = PublicTournamentResource::collection(
            $this->publicTournamentService->getRecentShowcase(self::HOME_RECENT_TOURNAMENTS_LIMIT),
        )->resolve();

        $recentScrims = $this->publicScrimService->getRecentShowcase(self::HOME_RECENT_SCRIMS_LIMIT);

        return Inertia::render('Welcome', [
            'recentTournaments' => $recentTournaments,
            'recentScrims' => $recentScrims,
        ])->with('seo', $seo = $this->seoService->forHome())->withViewData('seo', $seo);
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

