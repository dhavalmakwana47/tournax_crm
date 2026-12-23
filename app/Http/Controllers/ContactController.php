<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\ContactSubmissionDTO;
use App\Http\Requests\SubmitContactRequest;
use App\Services\ContactService;
use App\Services\Seo\SeoService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ContactController extends Controller
{
    public function __construct(
        private readonly ContactService $service,
        private readonly SeoService $seoService,
    ) {}

    public function index(): InertiaResponse
    {
        return Inertia::render('Contact')
            ->with('seo', $seo = $this->seoService->forContact())->withViewData('seo', $seo);
    }

    public function store(SubmitContactRequest $request): RedirectResponse
    {
        $dto = ContactSubmissionDTO::fromRequest($request->validated());

        $this->service->create($dto);

        return back()->with('success', 'Your message has been sent successfully. We will get back to you shortly.');
    }
}
