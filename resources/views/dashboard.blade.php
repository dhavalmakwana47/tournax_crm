@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
@php
    $stats = [
        ['icon' => 'bi-people',      'label' => 'Total Users',       'value' => \App\Models\User::count(),                     'color' => '#f97316', 'bg' => 'rgba(249,115,22,.12)'],
        ['icon' => 'bi-shield-lock', 'label' => 'Roles',             'value' => \Spatie\Permission\Models\Role::count(),        'color' => '#6366f1', 'bg' => 'rgba(99,102,241,.12)'],
        ['icon' => 'bi-key',         'label' => 'Permissions',       'value' => \Spatie\Permission\Models\Permission::count(),  'color' => '#0ea5e9', 'bg' => 'rgba(14,165,233,.12)'],
        ['icon' => 'bi-trophy',      'label' => 'Tournaments',       'value' => 0,                                              'color' => '#10b981', 'bg' => 'rgba(16,185,129,.12)'],
    ];
@endphp

<div class="row g-3 mb-4">
    @foreach($stats as $stat)
    <div class="col-6 col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:{{ $stat['bg'] }}; color:{{ $stat['color'] }};">
                <i class="bi {{ $stat['icon'] }}"></i>
            </div>
            <div class="stat-card-label">{{ $stat['label'] }}</div>
            <div class="stat-card-value">{{ $stat['value'] }}</div>
        </div>
    </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card-dark p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span class="fw-semibold" style="color:var(--text-primary);">Roles Overview</span>
                <a href="{{ url('/roles') }}" class="btn btn-sm btn-accent-soft" style="font-size:.75rem;">View All</a>
            </div>
            @forelse(\Spatie\Permission\Models\Role::withCount('permissions')->get() as $role)
            <div class="d-flex align-items-center justify-content-between py-2" style="border-bottom:1px solid var(--border);">
                <div class="d-flex align-items-center gap-2">
                    <div style="width:.5rem;height:.5rem;border-radius:50%;background:var(--accent);"></div>
                    <span style="font-size:.84rem;color:var(--text-primary);font-weight:500;">{{ $role->name }}</span>
                </div>
                <span class="badge badge-accent">{{ $role->permissions_count }} perms</span>
            </div>
            @empty
            <p class="text-secondary" style="font-size:.82rem;">No roles created yet.</p>
            @endforelse
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-dark p-4 h-100">
            <div class="fw-semibold mb-3" style="color:var(--text-primary);">Quick Actions</div>
            <div class="d-flex flex-column gap-2">
                @foreach([
                    ['/users/create',       'bi-person-plus',  'Add New User',       'Create a new user account'],
                    ['/roles/create',       'bi-shield-lock',  'Create Role',        'Define a new role with permissions'],
                    ['/permissions/create', 'bi-key',          'Add Permission',     'Register a new permission'],
                    ['/users/roles',        'bi-person-badge', 'Manage User Roles',  'Assign or remove user roles'],
                ] as [$href, $icon, $label, $desc])
                <a href="{{ url($href) }}" class="quick-link">
                    <i class="bi {{ $icon }}"></i>
                    <div>
                        <div style="font-weight:600;font-size:.82rem;color:var(--text-primary);">{{ $label }}</div>
                        <div style="font-size:.72rem;color:var(--text-muted);">{{ $desc }}</div>
                    </div>
                    <i class="bi bi-chevron-right ms-auto" style="font-size:.7rem;color:var(--text-muted);"></i>
                </a>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
