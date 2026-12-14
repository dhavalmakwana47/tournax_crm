<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\UpdatePasswordDTO;
use App\DTOs\UpdateProfileDTO;
use App\Http\Requests\Portal\UpdatePortalPasswordRequest;
use App\Http\Requests\Portal\UpdateGeminiApiKeyRequest;
use App\Http\Requests\Portal\UpdatePortalProfileRequest;
use Illuminate\Http\JsonResponse;
use App\Http\Resources\ProfileResource;
use App\Models\User;
use App\Services\Player\PlayerStatsService;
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
        private readonly PlayerStatsService $playerStatsService,
    ) {}

    public function editOrganizer(Request $request): InertiaResponse
    {
        return $this->renderProfilePage($request, 'Organizer/Profile/Edit');
    }

    public function editPlayer(Request $request): InertiaResponse
    {
        $user = $this->profileService->getProfile((int) $request->user()->id);

        return Inertia::render('Player/Profile/Edit', [
            'profile'      => array_merge(
                (new ProfileResource($user))->resolve($request),
                ['created_at' => $user->created_at?->toISOString()],
            ),
            'avatarOptions' => User::defaultAvatars(),
            'gameProfiles'  => $this->playerStatsService->getGameProfilesPayload((int) $user->id),
            'games'         => $this->playerStatsService->getGamesPayload(),
            'playerRoles'   => \App\Enums\PlayerRole::options(),
        ]);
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
        $hadPassword = (bool) $request->user()?->hasPassword();
        $dto         = UpdatePasswordDTO::fromRequest($request->validated());
        $this->profileService->updatePassword((int) $request->user()->id, $dto);

        $message = $hadPassword
            ? 'Password updated successfully.'
            : 'Password set successfully. You can now log in with your email and password.';

        return back()->with('success', $message);
    }

    public function updateGeminiKey(UpdateGeminiApiKeyRequest $request): JsonResponse
    {
        $user = $this->profileService->updateProfile(
            (int) $request->user()->id,
            UpdateProfileDTO::fromRequest($request->validated()),
        );

        return response()->json([
            'success'               => true,
            'message'               => 'Personal Gemini API key saved successfully.',
            'has_gemini_api_key'    => $user->hasGeminiApiKey(),
            'gemini_api_key_masked' => $user->maskedGeminiApiKey(),
        ]);
    }

    private function renderProfilePage(Request $request, string $component): InertiaResponse
    {
        $user = $this->profileService->getProfile((int) $request->user()->id);

        return Inertia::render($component, [
            'profile' => array_merge(
                (new ProfileResource($user))->resolve($request),
                ['created_at' => $user->created_at?->toISOString()],
            ),
            'avatarOptions' => User::defaultAvatars(),
        ]);
    }
}

