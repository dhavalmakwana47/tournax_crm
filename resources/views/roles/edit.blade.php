@extends('layouts.app')
@section('title', 'Edit Role')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <a href="{{ url('/roles') }}">Roles</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Edit — {{ $role->name }}</span>
@endsection

@section('content')
@php $assignedPerms = $role->permissions->pluck('name')->toArray(); @endphp

<div class="page-header">
    <div class="page-header-left d-flex align-items-center gap-2">
        <a href="{{ url('/roles') }}" class="back-link"><i class="bi bi-arrow-left"></i></a>
        <div>
            <h1 class="page-title">Edit Role — <span style="color:var(--accent);">{{ $role->name }}</span></h1>
            <p class="page-subtitle">Update role name and sync permissions</p>
        </div>
    </div>
</div>

<form id="roleForm" data-id="{{ $role->id }}">
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-dark p-4">
            <div class="mb-3">
                <label class="form-label">Role Name <span style="color:#f87171;">*</span></label>
                <input type="text" name="name" value="{{ $role->name }}" class="form-control" required>
            </div>
            <div class="mb-4">
                <label class="form-label">Guard</label>
                <input type="text" name="guard_name" value="{{ $role->guard_name }}" class="form-control">
            </div>
            <button type="submit" class="btn btn-accent w-100">
                <i class="bi bi-check-lg me-1"></i> Save Changes
            </button>
            <a href="{{ url('/roles') }}" class="btn btn-muted w-100 mt-2">Cancel</a>

            @if(!in_array($role->name, \App\Enums\RoleEnum::protected()))
            <hr style="border-color:var(--border);margin:1rem 0;">
            <button type="button" id="deleteBtn" class="btn btn-danger-soft w-100">
                <i class="bi bi-trash me-1"></i> Delete Role
            </button>
            @endif
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-dark p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span style="font-weight:600;color:var(--text-primary);">Permissions</span>
                <button type="button" id="selectAll" class="btn btn-sm btn-accent-soft" style="font-size:.75rem;">
                    Select All
                </button>
            </div>

            @forelse($permissions as $module => $perms)
            <div class="mb-4">
                <div class="module-header">
                    <span class="module-label">{{ $module }}</span>
                    <div class="module-line"></div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach($perms as $perm)
                    <label class="perm-label">
                        <input type="checkbox" name="permissions[]" value="{{ $perm->name }}"
                            class="perm-check" {{ in_array($perm->name, $assignedPerms) ? 'checked' : '' }}>
                        {{ $perm->name }}
                    </label>
                    @endforeach
                </div>
            </div>
            @empty
            <p style="color:var(--text-muted);font-size:.84rem;">No permissions available.</p>
            @endforelse
        </div>
    </div>
</div>
</form>
@endsection

@push('scripts')
<script>
const roleId = document.getElementById('roleForm').dataset.id;
const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

document.getElementById('selectAll').addEventListener('click', function() {
    const checks = document.querySelectorAll('.perm-check');
    const allChecked = [...checks].every(c => c.checked);
    checks.forEach(c => c.checked = !allChecked);
    this.textContent = allChecked ? 'Select All' : 'Deselect All';
});

document.getElementById('roleForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = this.querySelector('[type=submit]');
    btn.disabled = true; btn.textContent = 'Saving…';

    const [nameRes] = await Promise.all([
        fetch(`/api/v1/roles/${roleId}`, {
            method: 'PUT', headers,
            body: JSON.stringify({ name: this.name.value, guard_name: this.guard_name.value }),
        }),
        fetch(`/api/v1/roles/${roleId}/permissions/sync`, {
            method: 'POST', headers,
            body: JSON.stringify({ permissions: [...document.querySelectorAll('.perm-check:checked')].map(c => c.value) }),
        }),
    ]);

    if (nameRes.ok) window.location.href = '/roles';
    else {
        btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Save Changes';
        const j = await nameRes.json();
        alert(Object.values(j.errors ?? { m: j.message }).flat().join('\n'));
    }
});

@if(!in_array($role->name, \App\Enums\RoleEnum::protected()))
document.getElementById('deleteBtn').addEventListener('click', async function() {
    if (!confirm('Delete role "{{ $role->name }}"? This cannot be undone.')) return;
    const res = await fetch(`/api/v1/roles/${roleId}`, {
        method: 'DELETE', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });
    if (res.ok) window.location.href = '/roles';
});
@endif
</script>
@endpush
