@extends('layouts.app')
@section('title', 'Create Role')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <a href="{{ url('/roles') }}">Roles</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Create Role</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center gap-2">
        <a href="{{ url('/roles') }}" class="back-link"><i class="bi bi-arrow-left"></i></a>
        <div>
            <h1 class="page-title">Create Role</h1>
            <p class="page-subtitle">Define a new role and assign permissions</p>
        </div>
    </div>
</div>

<form id="roleForm" action="{{ url('/roles') }}">
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-dark p-4">
            <div class="mb-3">
                <label class="form-label">Role Name <span style="color:#f87171;">*</span></label>
                <input type="text" name="name" class="form-control" placeholder="e.g. Moderator" required>
            </div>
            <div class="mb-4">
                <label class="form-label">Guard</label>
                <input type="text" name="guard_name" value="web" class="form-control">
                <div class="form-text">Leave as "web" for standard use</div>
            </div>
            <button type="submit" class="btn btn-accent w-100">
                <i class="bi bi-check-lg me-1"></i> Create Role
            </button>
            <a href="{{ url('/roles') }}" class="btn btn-muted w-100 mt-2">Cancel</a>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-dark p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span style="font-weight:600;color:var(--text-primary);">Assign Permissions</span>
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
                        <input type="checkbox" name="permissions[]" value="{{ $perm->name }}" class="perm-check">
                        {{ $perm->name }}
                    </label>
                    @endforeach
                </div>
            </div>
            @empty
            <p style="color:var(--text-muted);font-size:.84rem;">No permissions available. Create some first.</p>
            @endforelse
        </div>
    </div>
</div>
</form>
@endsection

@push('scripts')
<script>
document.getElementById('selectAll').addEventListener('click', function() {
    const checks = document.querySelectorAll('.perm-check');
    const allChecked = [...checks].every(c => c.checked);
    checks.forEach(c => c.checked = !allChecked);
    this.textContent = allChecked ? 'Select All' : 'Deselect All';
});

document.getElementById('roleForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = this.querySelector('[type=submit]');
    btn.disabled = true; btn.textContent = 'Creating…';
    const res = await fetch(this.action, {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json', 
            'Accept': 'application/json', 
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            name: this.name.value,
            guard_name: this.guard_name.value,
            permissions: [...document.querySelectorAll('.perm-check:checked')].map(c => c.value),
        }),
    });
    const json = await res.json();
    if (res.ok) window.location.href = '/roles';
    else {
        btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Create Role';
        alert(Object.values(json.errors ?? { m: json.message }).flat().join('\n'));
    }
});
</script>
@endpush
