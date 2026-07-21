@extends('layouts.app')
@section('title', 'Roles')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Roles</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Roles</h1>
        <p class="page-subtitle">Manage roles and their assigned permissions</p>
    </div>
    <div class="page-actions">
        <a href="{{ url('/roles/create') }}" class="btn btn-accent btn-sm">
            <i class="bi bi-plus-lg me-1"></i> New Role
        </a>
    </div>
</div>

<div class="card-dark p-3">
    <div class="table-responsive-tx">
    <table id="rolesTable" class="table table-dark w-100">
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Guard</th>
                <th>Permissions</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
    </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
const protectedRoles = @json(\App\Enums\RoleEnum::protected());

$('#rolesTable').DataTable({
    scrollX: true,
    processing: true,
    serverSide: true,
    ajax: '{{ url('/roles/datatable') }}',
    columns: [
        { data: 'id',                name: 'id',                width: '50px' },
        { data: 'name',              name: 'name',              render: v => `<span style="font-weight:600;">${v}</span>` },
        { data: 'guard_name',        name: 'guard_name',        render: v => `<span class="badge badge-muted">${v}</span>` },
        { data: 'permissions_count', name: 'permissions_count', searchable: false,
          render: v => `<span class="badge badge-accent">${v} permission${v !== 1 ? 's' : ''}</span>` },
        { data: 'created_at',        name: 'created_at',
          render: v => v ? new Date(v).toLocaleDateString('en-GB', {day:'2-digit',month:'short',year:'numeric'}) : '—' },
        { data: 'actions',           name: 'actions', orderable: false, searchable: false, width: '90px',
          render: (id, type, row) => {
            const isProtected = protectedRoles.includes(row.name);
            const edit = `<a href="/roles/${id}/edit" class="btn btn-sm btn-muted" style="padding:.25rem .45rem;" title="Edit"><i class="bi bi-pencil" style="font-size:.8rem;"></i></a>`;
            const del  = isProtected ? '' : `<button onclick="deleteRole(${id})" class="btn btn-sm btn-danger-soft" style="padding:.25rem .45rem;" title="Delete"><i class="bi bi-trash" style="font-size:.8rem;"></i></button>`;
            return `<div class="d-flex gap-1">${edit}${del}</div>`;
          }},
    ],
    order: [[0, 'asc']],
    pageLength: 10,
    language: { search: '', searchPlaceholder: 'Search roles…', zeroRecords: 'No roles found.' },
});

function deleteRole(id) {
    if (!confirm('Delete this role?')) return;
    fetch(`/roles/${id}`, {
        method: 'DELETE',
        headers: { 
            'Accept': 'application/json', 
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
    }).then(r => r.ok ? $('#rolesTable').DataTable().ajax.reload() : r.json().then(j => alert(j.message)));
}
</script>
@endpush
