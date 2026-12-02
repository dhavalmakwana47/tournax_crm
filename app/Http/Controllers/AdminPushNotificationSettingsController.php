<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Admin\UpdatePushNotificationSettingsDTO;
use App\Http\Requests\Admin\UpdatePushNotificationSettingsRequest;
use App\Services\Admin\PushNotificationSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminPushNotificationSettingsController extends Controller
{
    public function __construct(
        private readonly PushNotificationSettingsService $settingsService,
    ) {}

    public function edit(): View
    {
        return view('admin.settings.notifications', [
            'settings' => $this->settingsService->getOverview(),
        ]);
    }

    public function update(UpdatePushNotificationSettingsRequest $request): RedirectResponse
    {
        $dto = UpdatePushNotificationSettingsDTO::fromArray($request->validated());
        $updated = $this->settingsService->update($dto, (int) $request->user()->id);

        $statusLabel = $updated['pusherNotificationsEnabled']
            ? 'enabled'
            : 'disabled (force-closed)';

        return back()->with('success', "Live Pusher push notifications have been {$statusLabel}.");
    }
}

