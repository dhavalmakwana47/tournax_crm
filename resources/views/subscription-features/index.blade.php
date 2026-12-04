@extends('layouts.app')
@section('title', 'Subscription Features')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Subscription Features</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Subscription Features</h1>
        <p class="page-subtitle">Manage features available for subscription plans</p>
    </div>
    <div class="page-actions">
        <a href="{{ url('/subscription-features/create') }}" class="btn btn-accent btn-sm">
            <i class="bi bi-plus-lg me-1"></i> New Feature
        </a>
    </div>
</div>

<div class="card-dark p-3">
    <div class="table-responsive-tx">
    <table id="featuresTable" class="table table-dark w-100">
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>
        </thead>
    </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
$('#featuresTable').DataTable({
    scrollX: true,
    processing: true,
    serverSide: true,
    ajax: '{{ url('/subscription-features/datatable') }}',
    columns: [
        { data: 'id',          name: 'id',          visible: false, searchable: false },
        { data: 'name',        name: 'name',        render: v => `<span style="font-weight:600;">${v}</span>` },
        { data: 'description', name: 'description', render: v => v ? `<span style="color:var(--text-secondary);">${v}</span>` : '<span style="color:var(--text-muted);">—</span>' },
        { data: 'actions',     name: 'actions', orderable: false, searchable: false, width: '90px',
          render: id => {
            const edit = `<a href="/subscription-features/${id}/edit" class="btn btn-sm btn-muted" style="padding:.25rem .45rem;" title="Edit"><i class="bi bi-pencil" style="font-size:.8rem;"></i></a>`;
            const del  = `<button onclick="deleteFeature('${id}')" class="btn btn-sm btn-danger-soft" style="padding:.25rem .45rem;" title="Delete"><i class="bi bi-trash" style="font-size:.8rem;"></i></button>`;
            return `<div class="d-flex gap-1">${edit}${del}</div>`;
          }},
    ],
    order: [[1, 'asc']],
    pageLength: 10,
    language: { search: '', searchPlaceholder: 'Search features…', zeroRecords: 'No subscription features found.' },
});

function deleteFeature(id) {
    if (!confirm('Delete this subscription feature?')) return;
    fetch(`/subscription-features/${id}`, {
        method: 'DELETE',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
        },
    }).then(r => r.ok ? $('#featuresTable').DataTable().ajax.reload() : r.json().then(j => alert(j.message)));
}
</script>
@endpush
