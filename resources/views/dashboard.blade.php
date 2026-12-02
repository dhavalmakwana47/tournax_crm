@extends('layouts.app')
@section('title', 'Admin Analytics Dashboard')

@push('styles')
<style>
    .dash-kpi-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 1rem 1.15rem;
        height: 100%;
        min-width: 0;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: border-color .15s;
    }
    .dash-kpi-card:hover { border-color: rgba(249,115,22,.32); }
    .dash-kpi-label {
        font-size: .7rem;
        text-transform: uppercase;
        letter-spacing: .07em;
        font-weight: 700;
        color: var(--text-secondary);
    }
    .dash-kpi-value {
        font-size: 1.65rem;
        font-weight: 800;
        color: var(--text-primary);
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }
    .dash-kpi-sub {
        font-size: .74rem;
        color: var(--text-muted);
        line-height: 1.4;
    }
    .dash-kpi-icon {
        width: 2.25rem;
        height: 2.25rem;
        border-radius: var(--radius-sm);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }
    .dash-progress {
        height: 6px;
        border-radius: 99px;
        background: rgba(255,255,255,.07);
        overflow: hidden;
    }
    .dash-progress-bar {
        height: 100%;
        border-radius: 99px;
    }
    .dash-row-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        padding: .55rem 0;
        border-bottom: 1px solid var(--border);
        font-size: .82rem;
    }
    .dash-row-item:last-child { border-bottom: none; padding-bottom: 0; }
    .dash-chart-box {
        position: relative;
        height: 260px;
        width: 100%;
    }
    .dash-donut-box {
        position: relative;
        height: 190px;
        width: 100%;
    }
    @media (max-width: 575px) {
        .dash-kpi-card { padding: .8rem; }
        .dash-kpi-value { font-size: 1.35rem; }
        .dash-chart-box { height: 220px; }
    }
</style>
@endpush

@section('content')
@php
    $users = $analytics['users'];
    $tournaments = $analytics['tournaments'];
    $blog = $analytics['blog'];
    $support = $analytics['support'];
    $catalog = $analytics['catalog'];
    $telemetry = $analytics['telemetry'];
    $roles = $analytics['roles'];
    $timeSeries = $analytics['timeSeries'];

    $tStatus = $tournaments['byStatus'];
    $matches = $tournaments['matches'];
    $requests = $tournaments['participationRequests'];
@endphp

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Platform Data &amp; Operations Overview</h1>
        <p class="page-subtitle">Real-time cross-domain telemetry across users, championships, match lobbies, editorial views, and queues</p>
    </div>
    <div class="page-actions d-flex flex-wrap gap-2">
        <a href="{{ route('admin.blog.create') }}" class="btn btn-accent btn-sm">
            <i class="bi bi-pencil-square me-1"></i> Publish Article
        </a>
        <a href="{{ url('/games') }}" class="btn btn-muted btn-sm">
            <i class="bi bi-controller me-1"></i> Games
        </a>
        <a href="{{ url('/support') }}" class="btn btn-muted btn-sm">
            <i class="bi bi-headset me-1"></i> Support
            @if(($support['pending'] ?? 0) > 0)
                <span class="badge ms-1" style="background:rgba(249,115,22,.22);color:#fb923c;">{{ $support['pending'] }}</span>
            @endif
        </a>
    </div>
</div>

{{-- Row 1: Core Platform KPIs --}}
<div class="row g-2 g-sm-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="dash-kpi-card">
            <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                <span class="dash-kpi-label">Platform Users</span>
                <span class="dash-kpi-icon" style="background:rgba(249,115,22,.14);color:#fb923c;">
                    <i class="bi bi-people-fill"></i>
                </span>
            </div>
            <div class="dash-kpi-value">{{ number_format($users['total']) }}</div>
            <div class="dash-kpi-sub mt-1">
                <span class="text-success fw-semibold">+{{ number_format($users['new7d']) }}</span> in 7d &middot;
                {{ $users['verificationRate'] }}% verified &middot;
                {{ number_format($users['active24h']) }} active 24h
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="dash-kpi-card">
            <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                <span class="dash-kpi-label">Tournaments</span>
                <span class="dash-kpi-icon" style="background:rgba(16,185,129,.14);color:#34d399;">
                    <i class="bi bi-trophy-fill"></i>
                </span>
            </div>
            <div class="dash-kpi-value">{{ number_format($tournaments['totalTournaments']) }}</div>
            <div class="dash-kpi-sub mt-1">
                <span style="color:#34d399;" class="fw-semibold">{{ $tStatus['live'] ?? 0 }} live</span> &middot;
                {{ $tStatus['published'] ?? 0 }} published &middot;
                {{ $tStatus['completed'] ?? 0 }} done
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="dash-kpi-card">
            <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                <span class="dash-kpi-label">Squads &amp; Requests</span>
                <span class="dash-kpi-icon" style="background:rgba(59,130,246,.14);color:#60a5fa;">
                    <i class="bi bi-diagram-3-fill"></i>
                </span>
            </div>
            <div class="dash-kpi-value">{{ number_format($tournaments['totalTeams']) }}</div>
            <div class="dash-kpi-sub mt-1">
                {{ number_format($tournaments['totalPlayers']) }} players &middot;
                <span style="color:#fbbf24;" class="fw-semibold">{{ $requests['pending'] ?? 0 }} pending</span>
                ({{ $requests['approvalRate'] ?? 0 }}% approved)
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="dash-kpi-card">
            <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                <span class="dash-kpi-label">Blog Views &amp; Support</span>
                <span class="dash-kpi-icon" style="background:rgba(168,85,247,.14);color:#c084fc;">
                    <i class="bi bi-bar-chart-fill"></i>
                </span>
            </div>
            <div class="dash-kpi-value">{{ number_format($blog['totalViews']) }}</div>
            <div class="dash-kpi-sub mt-1">
                {{ $blog['published'] }}/{{ $blog['total'] }} articles live &middot;
                <span class="fw-semibold" style="color:{{ ($support['pending'] ?? 0) > 0 ? '#f87171' : '#34d399' }};">
                    {{ $support['pending'] ?? 0 }} open tickets
                </span>
            </div>
        </div>
    </div>
</div>

{{-- Row 2: Time-Series Growth Pipeline & Tournament Breakdown Charts --}}
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card-dark p-3 p-sm-4 h-100">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h2 class="fs-6 fw-bold mb-0">14-Day Activity Pipeline</h2>
                    <p class="dash-kpi-sub mb-0">Daily registrations, squad participation requests, and new tournaments created</p>
                </div>
                <div class="d-flex flex-wrap gap-2 small">
                    <span class="badge" style="background:rgba(249,115,22,.15);color:#fb923c;">Signups (14d)</span>
                    <span class="badge" style="background:rgba(59,130,246,.15);color:#60a5fa;">Squad Requests</span>
                    <span class="badge" style="background:rgba(16,185,129,.15);color:#34d399;">Tournaments</span>
                </div>
            </div>
            <div class="dash-chart-box">
                <canvas id="activityPipelineChart"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-dark p-3 p-sm-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <h2 class="fs-6 fw-bold mb-0">Tournaments by Status &amp; Game</h2>
                <p class="dash-kpi-sub mb-3">Lifecycle mix and top active game titles</p>
                <div class="dash-donut-box mb-3">
                    <canvas id="tournamentStatusChart"></canvas>
                </div>
            </div>

            <div>
                @forelse($tournaments['gamesDistribution'] as $game)
                    <div class="dash-row-item">
                        <span class="text-truncate" style="color:var(--text-primary);font-weight:500;">
                            {{ $game['name'] }}
                            @if(!$game['isActive'])
                                <span class="badge badge-muted ms-1">Inactive</span>
                            @endif
                        </span>
                        <span class="badge badge-accent flex-shrink-0">{{ $game['tournamentsCount'] }} events</span>
                    </div>
                @empty
                    <div class="dash-kpi-sub">No games configured yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- Row 3: Cohorts, Match Engine & System Health Telemetry --}}
<div class="row g-3 mb-4">
    {{-- Users & Identity Funnel --}}
    <div class="col-lg-4">
        <div class="card-dark p-3 p-sm-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h2 class="fs-6 fw-bold mb-0">User &amp; Role Cohorts</h2>
                <a href="{{ url('/users') }}" class="btn btn-sm btn-muted" style="font-size:.72rem;">Users</a>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-secondary">Email Verification Rate</span>
                    <span class="fw-semibold">{{ $users['verified'] }} / {{ $users['total'] }} ({{ $users['verificationRate'] }}%)</span>
                </div>
                <div class="dash-progress">
                    <div class="dash-progress-bar" style="width:{{ $users['verificationRate'] }}%;background:#10b981;"></div>
                </div>
            </div>

            <div class="dash-row-item">
                <span class="text-secondary">Registered Organizations</span>
                <span class="fw-bold">{{ number_format($users['organizationsCount']) }}</span>
            </div>
            <div class="dash-row-item">
                <span class="text-secondary">Active Users (24h / 7d)</span>
                <span class="fw-bold">{{ number_format($users['active24h']) }} / {{ number_format($users['active7d']) }}</span>
            </div>
            <div class="dash-row-item">
                <span class="text-secondary">New Signups (30d)</span>
                <span class="fw-bold text-success">+{{ number_format($users['new30d']) }}</span>
            </div>
            @foreach($users['byRole'] as $roleName => $roleUserCount)
                <div class="dash-row-item">
                    <span class="text-secondary">Role: {{ $roleName }}</span>
                    <span class="badge badge-muted">{{ number_format($roleUserCount) }} users</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Match & Participation Funnel --}}
    <div class="col-lg-4">
        <div class="card-dark p-3 p-sm-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h2 class="fs-6 fw-bold mb-0">Match Engine &amp; Requests</h2>
                <span class="badge badge-muted">{{ number_format($matches['total'] ?? 0) }} lobbies</span>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-secondary">Match Completion Rate</span>
                    <span class="fw-semibold">{{ $matches['completed'] ?? 0 }} / {{ $matches['total'] ?? 0 }} ({{ $matches['completionRate'] ?? 0 }}%)</span>
                </div>
                <div class="dash-progress">
                    <div class="dash-progress-bar" style="width:{{ $matches['completionRate'] ?? 0 }}%;background:#3b82f6;"></div>
                </div>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-4">
                    <div class="p-2 rounded text-center" style="background:var(--bg);border:1px solid var(--border);">
                        <div class="fw-bold" style="color:#34d399;">{{ $matches['live'] ?? 0 }}</div>
                        <div class="dash-kpi-sub">Live</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-2 rounded text-center" style="background:var(--bg);border:1px solid var(--border);">
                        <div class="fw-bold" style="color:#60a5fa;">{{ $matches['scheduled'] ?? 0 }}</div>
                        <div class="dash-kpi-sub">Scheduled</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-2 rounded text-center" style="background:var(--bg);border:1px solid var(--border);">
                        <div class="fw-bold">{{ $matches['completed'] ?? 0 }}</div>
                        <div class="dash-kpi-sub">Completed</div>
                    </div>
                </div>
            </div>

            <div class="dash-row-item">
                <span class="text-secondary">Tournament Registrations</span>
                <span class="fw-bold">{{ number_format($tournaments['totalTournamentTeams']) }} entries</span>
            </div>
            <div class="dash-row-item">
                <span class="text-secondary">Pending Join Requests</span>
                <span class="badge" style="background:rgba(245,158,11,.18);color:#fbbf24;">{{ $requests['pending'] ?? 0 }}</span>
            </div>
            <div class="dash-row-item">
                <span class="text-secondary">Approved / Rejected Requests</span>
                <span class="fw-semibold">{{ $requests['approved'] ?? 0 }} / {{ $requests['rejected'] ?? 0 }}</span>
            </div>
            <div class="dash-row-item">
                <span class="text-secondary">Formats (Solo / Duo / Squad)</span>
                <span class="fw-semibold">{{ $tournaments['byMode']['solo'] ?? 0 }} / {{ $tournaments['byMode']['duo'] ?? 0 }} / {{ $tournaments['byMode']['squad'] ?? 0 }}</span>
            </div>
        </div>
    </div>

    {{-- System Telemetry & Catalog --}}
    <div class="col-lg-4">
        <div class="card-dark p-3 p-sm-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h2 class="fs-6 fw-bold mb-0">System &amp; Queue Health</h2>
                @hasanyrole([\App\Enums\RoleEnum::SuperAdmin->value, \App\Enums\RoleEnum::Admin->value])
                    <a href="{{ route('commands.index') }}" class="btn btn-sm btn-muted" style="font-size:.72rem;">Commands</a>
                @endhasanyrole
            </div>

            <div class="dash-row-item">
                <span class="text-secondary">Queued Jobs Backlog</span>
                <span class="badge {{ $telemetry['pendingJobs'] > 50 ? 'badge-accent' : 'badge-muted' }}">
                    {{ number_format($telemetry['pendingJobs']) }} queued
                </span>
            </div>
            <div class="dash-row-item">
                <span class="text-secondary">Failed Jobs (24h / Total)</span>
                <span class="badge" style="background:{{ $telemetry['failedJobs24h'] > 0 ? 'rgba(239,68,68,.16)' : 'rgba(16,185,129,.12)' }};color:{{ $telemetry['failedJobs24h'] > 0 ? '#f87171' : '#34d399' }};">
                    {{ $telemetry['failedJobs24h'] }} / {{ $telemetry['failedJobsTotal'] }}
                </span>
            </div>
            <div class="dash-row-item">
                <span class="text-secondary">App Error Logs (7d)</span>
                <span class="badge" style="background:{{ $telemetry['appErrors7d'] > 0 ? 'rgba(245,158,11,.16)' : 'rgba(16,185,129,.12)' }};color:{{ $telemetry['appErrors7d'] > 0 ? '#fbbf24' : '#34d399' }};">
                    {{ number_format($telemetry['appErrors7d']) }}
                </span>
            </div>
            <div class="dash-row-item">
                <span class="text-secondary">Failed/Blocked Logins (24h)</span>
                <span class="fw-semibold">{{ number_format($telemetry['failedLogins24h']) }}</span>
            </div>
            <div class="dash-row-item">
                <span class="text-secondary">Blocked User Accounts</span>
                <span class="fw-semibold">{{ number_format($users['blocked']) }}</span>
            </div>
            <div class="dash-row-item">
                <span class="text-secondary">Active Games / Templates</span>
                <span class="fw-semibold">{{ $catalog['activeGames'] }}/{{ $catalog['totalGames'] }} &middot; {{ $catalog['templatesCount'] }}</span>
            </div>
            <div class="dash-row-item">
                <span class="text-secondary">Plans / Active Subs</span>
                <span class="fw-semibold">{{ $catalog['plansCount'] }} &middot; {{ $catalog['activeSubscriptions'] }} active</span>
            </div>
        </div>
    </div>
</div>

{{-- Row 4: Recent Tournaments + Top Blog Articles & Open Support Tickets --}}
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card-dark p-3 p-sm-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h2 class="fs-6 fw-bold mb-0">Recent Championships Pipeline</h2>
                    <p class="dash-kpi-sub mb-0">Latest events across all organizers with squad fill &amp; pending requests</p>
                </div>
            </div>

            @if(count($tournaments['recentTournaments']) > 0)
                <div class="table-responsive-tx">
                    <table class="table table-dark align-middle mb-0" style="min-width:600px;">
                        <thead>
                            <tr>
                                <th>Event</th>
                                <th>Game</th>
                                <th>Status</th>
                                <th>Squads</th>
                                <th>Pending</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tournaments['recentTournaments'] as $t)
                            <tr>
                                <td>
                                    <div class="fw-semibold text-truncate" style="max-width:210px;">{{ $t['name'] }}</div>
                                    <div class="dash-kpi-sub text-truncate" style="max-width:210px;">by {{ $t['organizerName'] }}</div>
                                </td>
                                <td><span class="badge badge-muted">{{ $t['gameName'] }}</span></td>
                                <td>
                                    @php
                                        $badgeColor = match($t['status']) {
                                            'live' => 'background:rgba(16,185,129,.15);color:#34d399;',
                                            'published' => 'background:rgba(59,130,246,.15);color:#60a5fa;',
                                            'completed' => 'background:rgba(245,158,11,.15);color:#fbbf24;',
                                            default => 'background:rgba(255,255,255,.08);color:var(--text-secondary);',
                                        };
                                    @endphp
                                    <span class="badge text-uppercase" style="{{ $badgeColor }}">{{ $t['status'] }}</span>
                                </td>
                                <td class="small">{{ $t['joinedTeams'] }} / {{ $t['maxTeams'] ?: '∞' }}</td>
                                <td>
                                    <span class="badge" style="background:{{ $t['pendingRequestsCount'] > 0 ? 'rgba(245,158,11,.18)' : 'rgba(255,255,255,.06)' }};color:{{ $t['pendingRequestsCount'] > 0 ? '#fbbf24' : 'var(--text-muted)' }};">
                                        {{ $t['pendingRequestsCount'] }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="dash-kpi-sub mb-0">No tournaments created yet.</p>
            @endif
        </div>
    </div>

    <div class="col-lg-5 d-flex flex-column gap-3">
        {{-- Top Performing Blog Posts --}}
        <div class="card-dark p-3 p-sm-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h2 class="fs-6 fw-bold mb-0">Top Articles by Views</h2>
                <a href="{{ route('admin.blog.index') }}" class="btn btn-sm btn-accent-soft" style="font-size:.72rem;">Manage Blog</a>
            </div>
            @forelse($blog['topPosts'] as $post)
                <div class="dash-row-item">
                    <div class="min-w-0" style="flex:1;">
                        <a href="{{ route('admin.blog.edit', $post['id']) }}" class="text-decoration-none fw-semibold d-block text-truncate" style="color:var(--text-primary);">
                            {{ $post['title'] }}
                        </a>
                        <div class="dash-kpi-sub">{{ $post['postType'] }} &middot; {{ $post['category'] }}</div>
                    </div>
                    <span class="badge flex-shrink-0" style="background:rgba(59,130,246,.15);color:#93c5fd;">
                        <i class="bi bi-eye me-1"></i>{{ number_format($post['views']) }}
                    </span>
                </div>
            @empty
                <div class="dash-kpi-sub">No articles published yet.</div>
            @endforelse
        </div>

        {{-- Pending Support Tickets --}}
        <div class="card-dark p-3 p-sm-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h2 class="fs-6 fw-bold mb-0">Open Support Queue</h2>
                <a href="{{ url('/support') }}" class="btn btn-sm btn-muted" style="font-size:.72rem;">View Queue</a>
            </div>
            @forelse($support['recentPending'] as $ticket)
                <div class="dash-row-item">
                    <div class="min-w-0" style="flex:1;">
                        <div class="fw-semibold text-truncate">{{ $ticket['subject'] }}</div>
                        <div class="dash-kpi-sub text-truncate">{{ $ticket['name'] }} ({{ $ticket['email'] }})</div>
                    </div>
                    <span class="badge badge-accent flex-shrink-0">Pending</span>
                </div>
            @empty
                <div class="dash-kpi-sub"><i class="bi bi-check-circle text-success me-1"></i>All support tickets resolved.</div>
            @endforelse
        </div>
    </div>
</div>

{{-- Row 5: Roles Overview & Quick Admin Actions --}}
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card-dark p-3 p-sm-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span class="fw-semibold" style="color:var(--text-primary);">Access Control &amp; Roles ({{ $telemetry['rolesCount'] }} roles · {{ $telemetry['permissionsCount'] }} perms)</span>
                <a href="{{ url('/roles') }}" class="btn btn-sm btn-accent-soft" style="font-size:.75rem;">View All</a>
            </div>
            @forelse($roles as $role)
            <div class="dash-row-item">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <div style="width:.5rem;height:.5rem;border-radius:50%;background:var(--accent);flex-shrink:0;"></div>
                    <span class="text-truncate" style="font-size:.84rem;color:var(--text-primary);font-weight:500;">{{ $role->name }}</span>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                    <span class="badge badge-muted">{{ $role->users_count }} users</span>
                    <span class="badge badge-accent">{{ $role->permissions_count }} perms</span>
                </div>
            </div>
            @empty
            <p class="dash-kpi-sub mb-0">No roles created yet.</p>
            @endforelse
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-dark p-3 p-sm-4 h-100">
            <div class="fw-semibold mb-3" style="color:var(--text-primary);">Quick Admin Actions</div>
            <div class="d-flex flex-column gap-2">
                @foreach([
                    [route('admin.blog.create'), 'bi-newspaper',      'Write Blog / News Post', 'Publish guides or patch notes with SEO & CTA'],
                    ['/games/create',            'bi-controller',     'Add New Game',           'Register a new game title for tournaments'],
                    ['/users/create',            'bi-person-plus',    'Add New User',           'Create an Admin, Organizer, or Player account'],
                    ['/users/roles',             'bi-person-badge',   'Manage User Roles',      'Assign or update user permissions and roles'],
                ] as [$href, $icon, $label, $desc])
                <a href="{{ url($href) }}" class="quick-link">
                    <i class="bi {{ $icon }}"></i>
                    <div class="min-w-0">
                        <div style="font-weight:600;font-size:.82rem;color:var(--text-primary);">{{ $label }}</div>
                        <div class="text-truncate" style="font-size:.72rem;color:var(--text-muted);">{{ $desc }}</div>
                    </div>
                    <i class="bi bi-chevron-right ms-auto" style="font-size:.7rem;color:var(--text-muted);"></i>
                </a>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(() => {
    if (typeof Chart === 'undefined') return;

    const timeSeries = @json($timeSeries);
    const statusMap = @json($tStatus);

    const pipelineEl = document.getElementById('activityPipelineChart');
    if (pipelineEl) {
        new Chart(pipelineEl, {
            type: 'line',
            data: {
                labels: timeSeries.labels || [],
                datasets: [
                    {
                        label: 'User Signups',
                        data: timeSeries.signups || [],
                        borderColor: '#f97316',
                        backgroundColor: 'rgba(249, 115, 22, 0.14)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2,
                        pointRadius: 2.5,
                    },
                    {
                        label: 'Squad Requests',
                        data: timeSeries.requests || [],
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59, 130, 246, 0.12)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2,
                        pointRadius: 2.5,
                    },
                    {
                        label: 'New Tournaments',
                        data: timeSeries.tournaments || [],
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.10)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2,
                        pointRadius: 2.5,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        borderColor: 'rgba(255,255,255,0.12)',
                        borderWidth: 1,
                    },
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(255,255,255,0.04)' },
                        ticks: { color: '#94a3b8', font: { size: 11 }, maxTicksLimit: 7 },
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(255,255,255,0.06)' },
                        ticks: { color: '#94a3b8', precision: 0, font: { size: 11 } },
                    },
                },
            },
        });
    }

    const donutEl = document.getElementById('tournamentStatusChart');
    if (donutEl) {
        const values = [
            Number(statusMap.live || 0),
            Number(statusMap.published || 0),
            Number(statusMap.draft || 0),
            Number(statusMap.completed || 0),
        ];
        const hasAny = values.some(v => v > 0);

        new Chart(donutEl, {
            type: 'doughnut',
            data: {
                labels: hasAny ? ['Live', 'Published', 'Draft', 'Completed'] : ['No Events'],
                datasets: [{
                    data: hasAny ? values : [1],
                    backgroundColor: hasAny
                        ? ['#10b981', '#3b82f6', '#64748b', '#f59e0b']
                        : ['rgba(255,255,255,0.08)'],
                    borderColor: '#1e293b',
                    borderWidth: 2,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#cbd5e1',
                            boxWidth: 10,
                            padding: 12,
                            font: { size: 11 },
                        },
                    },
                },
            },
        });
    }
})();
</script>
@endpush
