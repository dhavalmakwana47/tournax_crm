@extends('layouts.app')
@section('title', 'Push Notification Settings')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Push Notifications</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Pusher Live Push Notifications</h1>
        <p class="page-subtitle">Enable or force-disable real-time Pusher push alerts and browser desktop notification prompts across the website.</p>
    </div>
</div>

@if (!$settings['pusherConfigured'])
    <div class="alert border-0 mb-4" style="background:rgba(245,158,11,.12); color:#fcd34d; border:1px solid rgba(245,158,11,.3) !important;">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        Pusher credentials are incomplete in <code>.env</code>
        (Driver: <code>{{ $settings['broadcastDriver'] }}</code>,
        Key: <strong>{{ $settings['hasPusherKey'] ? 'OK' : 'Missing' }}</strong>,
        Secret: <strong>{{ $settings['hasPusherSecret'] ? 'OK' : 'Missing' }}</strong>,
        App ID: <strong>{{ $settings['hasPusherAppId'] ? 'OK' : 'Missing' }}</strong>).
        Set <code>BROADCAST_CONNECTION=pusher</code> and Pusher keys for live WebSocket push delivery.
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm" style="background:var(--surface, #0f172a); border:1px solid var(--border, #1e293b) !important;">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.settings.notifications.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="d-flex flex-column gap-4">
                        <!-- Master Pusher Switch -->
                        <div class="p-3 rounded-3 d-flex align-items-start justify-content-between gap-3" style="background:rgba(15,23,42,.65); border:1px solid rgba(51,65,85,.6);">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="fw-bold text-white" style="font-size:.95rem;">Real-Time Pusher Push Notifications</span>
                                    @if ($settings['pusherNotificationsEnabled'])
                                        <span class="badge rounded-pill" style="background:rgba(16,185,129,.18); color:#34d399;">Enabled</span>
                                    @else
                                        <span class="badge rounded-pill" style="background:rgba(239,68,68,.18); color:#fca5a5;">Disabled (Force-Closed)</span>
                                    @endif
                                </div>
                                <p class="mb-0 text-secondary" style="font-size:.82rem;">
                                    When enabled, TournaX broadcasts real-time Pusher events (room ID/password unlocks, entry approvals/rejections, match results) directly to connected Player Portal tabs. Turn this off to force-close all live Pusher push subscriptions without editing server config.
                                </p>
                            </div>

                            <div class="form-check form-switch m-0 pt-1">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    role="switch"
                                    id="pusher_notifications_enabled"
                                    name="pusher_notifications_enabled"
                                    value="1"
                                    style="width:2.75rem; height:1.45rem; cursor:pointer;"
                                    @checked(old('pusher_notifications_enabled', $settings['pusherNotificationsEnabled']))
                                >
                            </div>
                        </div>

                        <!-- Browser Desktop Alerts Prompt Switch -->
                        <div class="p-3 rounded-3 d-flex align-items-start justify-content-between gap-3" style="background:rgba(15,23,42,.65); border:1px solid rgba(51,65,85,.6);">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="fw-bold text-white" style="font-size:.95rem;">Browser Desktop Alert Popups</span>
                                    @if ($settings['browserAlertsEnabled'])
                                        <span class="badge rounded-pill" style="background:rgba(6,182,212,.18); color:#67e8f9;">Allowed</span>
                                    @else
                                        <span class="badge rounded-pill" style="background:rgba(100,116,139,.22); color:#94a3b8;">Muted</span>
                                    @endif
                                </div>
                                <p class="mb-0 text-secondary" style="font-size:.82rem;">
                                    Allows players to click <strong>Enable Desktop Alerts</strong> inside the notification bell to receive OS-level popup alerts alongside in-app Pusher toasts.
                                </p>
                            </div>

                            <div class="form-check form-switch m-0 pt-1">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    role="switch"
                                    id="browser_push_alerts_enabled"
                                    name="browser_push_alerts_enabled"
                                    value="1"
                                    style="width:2.75rem; height:1.45rem; cursor:pointer;"
                                    @checked(old('browser_push_alerts_enabled', $settings['browserAlertsEnabled']))
                                >
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mt-4 pt-3 border-top border-secondary border-opacity-25">
                        <button type="submit" class="btn btn-accent fw-semibold px-4">
                            <i class="bi bi-save2 me-1"></i> Save Push Notification Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm" style="background:var(--surface, #0f172a); border:1px solid var(--border, #1e293b) !important;">
            <div class="card-body p-4">
                <h6 class="fw-bold text-white mb-3"><i class="bi bi-hdd-network me-1 text-warning"></i> Environment Diagnostics</h6>
                <ul class="list-unstyled mb-0 d-flex flex-column gap-2" style="font-size:.82rem;">
                    <li class="d-flex justify-content-between">
                        <span class="text-secondary">Broadcast Driver</span>
                        <code class="text-light">{{ $settings['broadcastDriver'] }}</code>
                    </li>
                    <li class="d-flex justify-content-between">
                        <span class="text-secondary">Pusher Cluster</span>
                        <code class="text-light">{{ $settings['pusherCluster'] }}</code>
                    </li>
                    <li class="d-flex justify-content-between">
                        <span class="text-secondary">Pusher Key</span>
                        <span class="{{ $settings['hasPusherKey'] ? 'text-success' : 'text-warning' }} fw-semibold">
                            {{ $settings['hasPusherKey'] ? 'Configured' : 'Missing' }}
                        </span>
                    </li>
                    <li class="d-flex justify-content-between">
                        <span class="text-secondary">Pusher Secret</span>
                        <span class="{{ $settings['hasPusherSecret'] ? 'text-success' : 'text-warning' }} fw-semibold">
                            {{ $settings['hasPusherSecret'] ? 'Configured' : 'Missing' }}
                        </span>
                    </li>
                    <li class="d-flex justify-content-between">
                        <span class="text-secondary">Pusher App ID</span>
                        <span class="{{ $settings['hasPusherAppId'] ? 'text-success' : 'text-warning' }} fw-semibold">
                            {{ $settings['hasPusherAppId'] ? 'Configured' : 'Missing' }}
                        </span>
                    </li>
                    <li class="d-flex justify-content-between pt-2 mt-1 border-top border-secondary border-opacity-25">
                        <span class="text-secondary">Web Push (VAPID)</span>
                        <span class="{{ ($settings['webPushConfigured'] ?? false) ? 'text-success' : 'text-warning' }} fw-semibold">
                            {{ ($settings['webPushConfigured'] ?? false) ? 'Configured' : 'Run webpush:vapid' }}
                        </span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

