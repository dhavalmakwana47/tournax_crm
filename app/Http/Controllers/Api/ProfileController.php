<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\DTOs\UpdateProfileDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Services\ProfileService;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(private readonly ProfileService $profileService) {}

    /**
     * @group Profile
     * @authenticated
     *
     * Get authenticated user profile
     *
     * @response 200 scenario="Success" {
     *   "data": { "id": 1, "name": "John", "email": "john@example.com" }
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
     * Update authenticated user profile
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Profile updated successfully.",
     *   "data": { "id": 1, "name": "John Updated" }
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
}
