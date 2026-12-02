<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\UpdatePasswordDTO;
use App\DTOs\UpdateProfileDTO;
use App\Http\Requests\Portal\UpdatePortalPasswordRequest;
use App\Http\Requests\Portal\UpdatePortalProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PortalProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService,
    ) {}

    public function editOrganizer(Request $request): InertiaResponse
    {
        return $this->renderProfilePage($request, 'Organizer/Profile/Edit');
    }

    public function editPlayer(Request $request): InertiaResponse
    {
        return $this->renderProfilePage($request, 'Player/Profile/Edit');
    }

    public function editAdmin(Request $request): View
    {
        $user = $this->profileService->getProfile((int) $request->user()->id);

        return view('profile.edit', [
            'user'    => $user,
            'profile' => array_merge(
                (new ProfileResource($user))->resolve($request),
                ['created_at' => $user->created_at?->toISOString()],
            ),
        ]);
    }

    public function update(UpdatePortalProfileRequest $request): RedirectResponse
    {
        $dto = UpdateProfileDTO::fromRequest($request->validated());
        $this->profileService->updateProfile((int) $request->user()->id, $dto);

        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(UpdatePortalPasswordRequest $request): RedirectResponse
    {
        $dto = UpdatePasswordDTO::fromRequest($request->validated());
        $this->profileService->updatePassword((int) $request->user()->id, $dto);

        return back()->with('success', 'Password updated successfully.');
    }

    private function renderProfilePage(Request $request, string $component): InertiaResponse
    {
        $user = $this->profileService->getProfile((int) $request->user()->id);

        return Inertia::render($component, [
            'profile' => array_merge(
                (new ProfileResource($user))->resolve($request),
                ['created_at' => $user->created_at?->toISOString()],
            ),
        ]);
    }
}

