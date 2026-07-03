@extends('layouts.app')
@section('title', 'User Roles')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <a href="{{ url('/users') }}">Users</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">User Roles</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">User Roles</h1>
        <p class="page-subtitle">Assign or remove roles from users</p>
    </div>
    <div class="page-actions">
        <a href="{{ url('/users') }}" class="btn btn-muted btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Users
        </a>
    </div>
</div>

<div class="card-dark p-3">
    <div class="table-responsive-tx">
    <table id="userRolesTable" class="table table-dark w-100">
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Current Roles</th>
                <th>Assign Role</th>
            </tr>
        </thead>
    </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
const allRoles = @json(\Spatie\Permission\Models\Role::pluck('name'));

const table = $('#userRolesTable').DataTable({
    scrollX: true,
    processing: true,
    serverSide: true,
    ajax: '{{ url('/users/datatable') }}',
    columns: [
        { data: 'id',      name: 'id',    width: '50px' },
        { data: 'name',    name: 'name',  render: v => `<span style="font-weight:600;">${v}</span>` },
        { data: 'email',   name: 'email', render: v => `<span style="color:var(--text-secondary);">${v}</span>` },
        { data: 'roles',   name: 'roles', orderable: false, searchable: false,
          render: (val, type, row) => val
            ? val.split(',').map(r => r.trim()).filter(Boolean).map(r =>
                `<span class="badge badge-accent d-inline-flex align-items-center gap-1 me-1 mb-1">
                    ${r}
                    <button onclick="removeRole(${row.id},'${r}')" style="background:none;border:none;color:var(--accent);padding:0;line-height:1;cursor:pointer;">
                        <i class="bi bi-x" style="font-size:.75rem;"></i>
                    </button>
                </span>`).join('')
            : '<span style="color:var(--text-muted);font-size:.75rem;">No roles</span>' },
        { data: 'actions', name: 'actions', orderable: false, searchable: false,
          render: id => {
            const opts = allRoles.map(r => `<option value="${r}">${r}</option>`).join('');
            return `<div class="d-flex gap-2 align-items-center">
                <select id="rs_${id}" class="form-select form-select-sm" style="width:auto;min-width:130px;">
                    <option value="">Select role…</option>${opts}
                </select>
                <button onclick="assignRole(${id})" class="btn btn-sm btn-accent-soft" title="Assign">
                    <i class="bi bi-plus-lg"></i>
                </button>
            </div>`;
          }},
    ],
    order: [[0, 'asc']],
    pageLength: 10,
    language: { search: '', searchPlaceholder: 'Search users…', zeroRecords: 'No users found.' },
});

async function apiFetch(url, body) {
    return fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(body),
    });
}

async function assignRole(userId) {
    const sel = document.getElementById(`rs_${userId}`);
    if (!sel?.value) return;
    const res = await apiFetch(`/api/v1/users/${userId}/roles/assign`, { role: sel.value });
    if (res.ok) table.ajax.reload(null, false);
    else { const j = await res.json(); alert(j.message ?? 'Error assigning role'); }
}

async function removeRole(userId, role) {
    if (!confirm(`Remove role "${role}" from this user?`)) return;
    const res = await apiFetch(`/api/v1/users/${userId}/roles/remove`, { role });
    if (res.ok) table.ajax.reload(null, false);
}
</script>
@endpush
