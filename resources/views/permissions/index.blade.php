@extends('layouts.app')
@section('title', 'Permissions')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Permissions</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Permissions</h1>
        <p class="page-subtitle">All system permissions grouped by module</p>
    </div>
    <div class="page-actions">
        <a href="{{ url('/permissions/create') }}" class="btn btn-accent btn-sm">
            <i class="bi bi-plus-lg me-1"></i> New Permission
        </a>
    </div>
</div>

<div class="card-dark p-3">
    <div class="table-responsive-tx">
    <table id="permissionsTable" class="table table-dark w-100">
        <thead>
            <tr>
                <th>#</th>
                <th>Permission</th>
                <th>Module</th>
                <th>Guard</th>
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
$('#permissionsTable').DataTable({
    scrollX: true,
    processing: true,
    serverSide: true,
    ajax: '{{ url('/permissions/datatable') }}',
    columns: [
        { data: 'id',         name: 'id',         width: '50px' },
        { data: 'name',       name: 'name',
          render: v => `<code style="color:var(--accent);background:var(--accent-soft);padding:.15rem .4rem;border-radius:.3rem;font-size:.8rem;">${v}</code>` },
        { data: 'module',     name: 'module',     searchable: false,
          render: v => `<span class="badge badge-muted text-capitalize">${v}</span>` },
        { data: 'guard_name', name: 'guard_name',
          render: v => `<span class="badge badge-muted">${v}</span>` },
        { data: 'created_at', name: 'created_at',
          render: v => v ? new Date(v).toLocaleDateString('en-GB', {day:'2-digit',month:'short',year:'numeric'}) : '—' },
        { data: 'actions',    name: 'actions', orderable: false, searchable: false, width: '60px',
          render: id => `<button onclick="deletePermission(${id})" class="btn btn-sm btn-danger-soft" style="padding:.25rem .45rem;" title="Delete"><i class="bi bi-trash" style="font-size:.8rem;"></i></button>` },
    ],
    order: [[2, 'asc'], [1, 'asc']],
    pageLength: 15,
    language: { search: '', searchPlaceholder: 'Search permissions…', zeroRecords: 'No permissions found.' },
});

function deletePermission(id) {
    if (!confirm('Delete this permission? It will be removed from all roles.')) return;
    fetch(`/permissions/${id}`, {
        method: 'DELETE',
        headers: { 
            'Accept': 'application/json', 
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
    }).then(r => r.ok
        ? $('#permissionsTable').DataTable().ajax.reload(null, false)
        : r.json().then(j => alert(j.message)));
}
</script>
@endpush
