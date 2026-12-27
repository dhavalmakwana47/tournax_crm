<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Organizer;

use App\DTOs\Organizer\UpdateOrganizationDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizer\UpdateOrganizationRequest;
use App\Models\OrganizationLink;
use App\Services\OrganizerOrganizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizerOrganizationApiController extends Controller
{
    public function __construct(
        private readonly OrganizerOrganizationService $organizationService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $organization = $this->organizationService->getForUser($user);

        $relativeLogoUrl = $organization?->logoPublicUrl();
        $logoUrl = $relativeLogoUrl !== null
            ? (str_starts_with($relativeLogoUrl, 'http://') || str_starts_with($relativeLogoUrl, 'https://')
                ? $relativeLogoUrl
                : rtrim($request->getSchemeAndHttpHost(), '/') . '/' . ltrim($relativeLogoUrl, '/'))
            : null;

        return response()->json([
            'success' => true,
            'data'    => [
                'organization_name'        => $organization ? $organization->name : ($user->name ?? ''),
                'contact_email'            => $organization ? ($organization->contact_email ?? '') : ($user->email ?? ''),
                'organization_description' => $organization?->description ?? '',
                'logo_url'                 => $logoUrl,
                'links'                    => $organization?->links->map(
                    static fn (OrganizationLink $link): array => [
                        'title' => $link->title,
                        'url'   => $link->url,
                    ],
                )->values()->all() ?? [],
                'limits'                   => [
                    'max_description_length' => UpdateOrganizationRequest::DESCRIPTION_MAX_LENGTH,
                    'max_logo_kb'            => UpdateOrganizationRequest::LOGO_MAX_KB,
                    'max_links'              => UpdateOrganizationRequest::MAX_LINKS,
                    'max_link_title_length'  => UpdateOrganizationRequest::LINK_TITLE_MAX_LENGTH,
                    'max_link_url_length'    => UpdateOrganizationRequest::LINK_URL_MAX_LENGTH,
                ],
            ],
        ]);
    }

    public function update(UpdateOrganizationRequest $request): JsonResponse
    {
        $dto = UpdateOrganizationDTO::fromArray(
            $request->validated(),
            $request->file('logo'),
        );

        $this->organizationService->updateOrganization($request->user(), $dto);

        return $this->show($request)->setStatusCode(200);
    }
}
