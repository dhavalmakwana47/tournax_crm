@extends('layouts.app')
@section('title', 'Subscription Plans')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Subscription Plans</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Subscription Plans</h1>
        <p class="page-subtitle">Manage pricing plans and billing cycles</p>
    </div>
    <div class="page-actions">
        <a href="{{ url('/subscription-plans/create') }}" class="btn btn-accent btn-sm">
            <i class="bi bi-plus-lg me-1"></i> New Plan
        </a>
    </div>
</div>

<div class="card-dark p-3">
    <div class="table-responsive-tx">
    <table id="plansTable" class="table table-dark w-100">
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Price</th>
                <th>Billing Cycle</th>
                <th>Limits</th>
                <th>Subscribers</th>
                <th>Status</th>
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
$('#plansTable').DataTable({
    scrollX: true,
    processing: true,
    serverSide: true,
    ajax: '{{ url('/subscription-plans/datatable') }}',
    columns: [
        { data: 'id',                       name: 'id',                       visible: false, searchable: false },
        { data: 'name',                     name: 'name',                     render: v => `<span style="font-weight:600;">${v}</span>` },
        { data: 'price',                    name: 'price',
          render: (v, t, r) => `<span style="font-weight:700;color:var(--accent);">${parseFloat(v).toFixed(2)} <span style="font-size:.72rem;color:var(--text-muted);">${r.currency}</span></span>` },
        { data: 'billing_cycle',            name: 'billing_cycle',
          render: v => `<span class="badge badge-muted">${v}</span>` },
        { data: 'max_teams',                name: 'max_teams',  searchable: false,
          render: (v, t, r) => {
            const teams = v ? `<span class="badge badge-accent me-1">${v} teams</span>` : '';
            const tour  = r.max_tournaments ? `<span class="badge badge-accent">${r.max_tournaments} tourns</span>` : '';
            return (teams || tour) ? teams + tour : '<span style="color:var(--text-muted);">Unlimited</span>';
          }},
        { data: 'user_subscriptions_count', name: 'user_subscriptions_count', searchable: false,
          render: v => `<span class="badge badge-muted">${v ?? 0}</span>` },
        { data: 'is_active',                name: 'is_active',  searchable: false,
          render: v => v
            ? `<span class="badge badge-success"><i class="bi bi-check-circle me-1"></i>Active</span>`
            : `<span class="badge" style="background:rgba(239,68,68,.12);color:#f87171;font-size:.7rem;"><i class="bi bi-x-circle me-1"></i>Inactive</span>` },
        { data: 'created_at',               name: 'created_at',
          render: v => v ? new Date(v).toLocaleDateString('en-GB', {day:'2-digit',month:'short',year:'numeric'}) : '—' },
        { data: 'actions',                  name: 'actions', orderable: false, searchable: false, width: '90px',
          render: id => {
            const edit = `<a href="/subscription-plans/${id}/edit" class="btn btn-sm btn-muted" style="padding:.25rem .45rem;" title="Edit"><i class="bi bi-pencil" style="font-size:.8rem;"></i></a>`;
            const del  = `<button onclick="deletePlan('${id}')" class="btn btn-sm btn-danger-soft" style="padding:.25rem .45rem;" title="Delete"><i class="bi bi-trash" style="font-size:.8rem;"></i></button>`;
            return `<div class="d-flex gap-1">${edit}${del}</div>`;
          }},
    ],
    order: [[7, 'desc']],
    pageLength: 10,
    language: { search: '', searchPlaceholder: 'Search plans…', zeroRecords: 'No subscription plans found.' },
});

function deletePlan(id) {
    if (!confirm('Delete this subscription plan?')) return;
    fetch(`/subscription-plans/${id}`, {
        method: 'DELETE',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
        },
    }).then(r => r.ok ? $('#plansTable').DataTable().ajax.reload() : r.json().then(j => alert(j.message)));
}
</script>
@endpush
