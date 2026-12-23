<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\PublicPlayerNotFoundException;
use App\Services\Player\PublicPlayerResumeService;
use App\Services\Seo\SeoService;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PublicPlayerController extends Controller
{
    public function __construct(
        private readonly PublicPlayerResumeService $resumeService,
        private readonly SeoService $seoService,
    ) {}

    public function show(string $username): InertiaResponse
    {
        try {
            $resume = $this->resumeService->getByUsername($username);
        } catch (PublicPlayerNotFoundException $e) {
            abort($e->getStatusCode(), $e->getMessage());
        }

        return Inertia::render('Players/Show', [
            'resume' => $resume,
        ])->with('seo', $seo = $this->seoService->forPublicPlayerResume($resume))->withViewData('seo', $seo);
    }
}

