<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Organizer\UpdateOrganizationDTO;
use App\Http\Requests\Organizer\UpdateOrganizationRequest;
use App\Models\OrganizationLink;
use App\Services\OrganizerOrganizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class OrganizerOrganizationController extends Controller
{
    public function __construct(
        private readonly OrganizerOrganizationService $organizationService,
    ) {}

    public function edit(Request $request): InertiaResponse
    {
        $user = $request->user();
        $organization = $this->organizationService->getForUser($user);

        return Inertia::render('Organizer/Organization/Edit', [
            'organization' => [
                'organization_name'        => $organization ? $organization->name : ($user->name ?? ''),
                'contact_email'            => $organization ? ($organization->contact_email ?? '') : ($user->email ?? ''),
                'organization_description' => $organization?->description ?? '',
                'logo_url'                 => $organization?->logoPublicUrl(),
                'links'                    => $organization?->links->map(
                    static fn (OrganizationLink $link): array => [
                        'title' => $link->title,
                        'url'   => $link->url,
                    ],
                )->values()->all() ?? [],
            ],
            'maxDescriptionLength'  => UpdateOrganizationRequest::DESCRIPTION_MAX_LENGTH,
            'maxContactEmailLength' => UpdateOrganizationRequest::CONTACT_EMAIL_MAX_LENGTH,
            'maxLogoKb'             => UpdateOrganizationRequest::LOGO_MAX_KB,
            'maxLinks'              => UpdateOrganizationRequest::MAX_LINKS,
            'maxLinkTitleLength'    => UpdateOrganizationRequest::LINK_TITLE_MAX_LENGTH,
            'maxLinkUrlLength'      => UpdateOrganizationRequest::LINK_URL_MAX_LENGTH,
        ]);
    }

    public function update(UpdateOrganizationRequest $request): RedirectResponse
    {
        $dto = UpdateOrganizationDTO::fromArray(
            $request->validated(),
            $request->file('logo'),
        );

        $this->organizationService->updateOrganization($request->user(), $dto);

        return back()->with('success', 'Organisation information saved successfully!');
    }
}
