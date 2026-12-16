<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\DTOs\UpdatePasswordDTO;
use App\DTOs\UpdateProfileDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Requests\Portal\UpdatePortalPasswordRequest;
use App\Http\Resources\ProfileResource;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(private readonly ProfileService $profileService) {}

    /**
     * @group Profile
     * @authenticated
     *
     * Get profile
     *
     * Returns the authenticated user's profile.
     *
     * @response 200 scenario="Success" {
     *   "data": { "id": 1, "name": "John", "email": "john@example.com", "username": "john123" }
     * }
     */
    public function show(Request $request): ProfileResource
    {
        $user = $this->profileService->getProfile((int) $request->user()->id);

        return new ProfileResource($user);
    }

    /**
     * @group Profile
     * @authenticated
     *
     * Update profile
     *
     * Updates the authenticated user's profile fields.
     *
     * @bodyParam name string optional Display name. Example: John Doe
     * @bodyParam username string optional Unique username. Example: johndoe99
     * @bodyParam country string optional ISO 3166-1 alpha-3 country code. Example: IND
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Profile updated successfully.",
     *   "data": { "id": 1, "name": "John Doe", "username": "johndoe99" }
     * }
     */
    public function update(UpdateProfileRequest $request): ProfileResource
    {
        $dto  = UpdateProfileDTO::fromRequest($request->validated());
        $user = $this->profileService->updateProfile((int) $request->user()->id, $dto);

        return (new ProfileResource($user))->additional([
            'success' => true,
            'message' => 'Profile updated successfully.',
        ]);
    }

    /**
     * @group Profile
     * @authenticated
     *
     * Change password
     *
     * Updates the authenticated user's password. Requires current_password when an existing password is set.
     */
    public function updatePassword(UpdatePortalPasswordRequest $request): JsonResponse
    {
        $hadPassword = (bool) $request->user()?->hasPassword();
        $dto = UpdatePasswordDTO::fromRequest($request->validated());
        $user = $this->profileService->updatePassword((int) $request->user()->id, $dto);

        $message = $hadPassword
            ? 'Password updated successfully.'
            : 'Password set successfully. You can now log in with your email and password.';

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'id' => $user->id,
                'has_password' => true,
            ],
        ]);
    }
}
