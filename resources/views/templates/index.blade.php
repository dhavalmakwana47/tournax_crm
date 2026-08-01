@extends('layouts.app')
@section('title', 'Templates')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Templates</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Templates</h1>
        <p class="page-subtitle">Manage graphic templates used in tournaments</p>
    </div>
    <div class="page-actions">
        @can('templates.create')
        <a href="{{ url('/templates/create') }}" class="btn btn-accent btn-sm">
            <i class="bi bi-plus-lg me-1"></i> New Template
        </a>
        @endcan
    </div>
</div>

<div class="card-dark p-3">
    {{-- Category Filter --}}
    <div class="d-flex align-items-center gap-2 mb-3">
        <span style="font-size:.75rem;color:var(--text-muted);font-weight:600;">Category:</span>
        <button class="cat-filter btn btn-sm btn-muted active" data-cat="all">All</button>
        <button class="cat-filter btn btn-sm btn-muted" data-cat="slot_list">
            <i class="bi bi-grid me-1"></i>Slot List
        </button>
        <button class="cat-filter btn btn-sm btn-muted" data-cat="leaderboard">
            <i class="bi bi-bar-chart me-1"></i>Leaderboard
        </button>
    </div>
    <div class="table-responsive-tx">
        <table id="templatesTable" class="table table-dark w-100">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Template</th>
                    <th>Category</th>
                    <th>Dimensions</th>
                    <th>Layers</th>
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
let activeCat = 'all';

// Client-side category filter
$.fn.dataTable.ext.search.push((settings, data) => {
    if (settings.nTable.id !== 'templatesTable') return true;
    if (activeCat === 'all') return true;
    // data[2] is the category_type column (index 2)
    return data[2].toLowerCase().includes(activeCat);
});

const table = $('#templatesTable').DataTable({
    responsive: true,
    processing: true,
    serverSide: false,
    ajax: '{{ url('/templates/datatable') }}',
    columns: [
        { data: 'id',            name: 'id',            visible: false, searchable: false },
        { data: 'name',          name: 'name',
          render: (v, t, r) => {
            const thumb = r.thumbnail
                ? `<img src="${r.thumbnail}" style="width:36px;height:36px;border-radius:6px;object-fit:cover;margin-right:8px;vertical-align:middle;" onerror="this.style.display='none'">`
                : `<span style="display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:6px;background:var(--accent-soft);margin-right:8px;vertical-align:middle;"><i class="bi bi-image" style="color:var(--accent);font-size:.9rem;"></i></span>`;
            return `<div style="display:flex;align-items:center;">${thumb}<span style="font-weight:600;">${v}</span></div>`;
          }},
        { data: 'category_type', name: 'category_type',
          render: v => {
            const label = v === 'leaderboard' ? 'Leaderboard' : 'Slot List';
            const color = v === 'leaderboard' ? 'var(--accent)' : '#a78bfa';
            return `<span class="badge" style="background:rgba(139,92,246,.12);color:${color};font-size:.7rem;">${label}</span>`;
          }},
        { data: 'width',         name: 'width', searchable: false,
          render: (v, t, r) => `<span style="font-size:.82rem;color:var(--text-muted);">${r.width} × ${r.height}</span>` },
        { data: 'layers_count',  name: 'layers_count', searchable: false,
          render: v => `<span class="badge badge-muted">${v ?? 0}</span>` },
        { data: 'created_at',    name: 'created_at',
          render: v => v ? new Date(v).toLocaleDateString('en-GB',{day:'2-digit',month:'short',year:'numeric'}) : '—' },
        { data: 'actions',       name: 'actions', orderable: false, searchable: false, width: '100px',
          render: id => {
            const view = `<a href="/templates/${id}" class="btn btn-sm btn-muted" style="padding:.25rem .45rem;" title="View"><i class="bi bi-eye" style="font-size:.8rem;"></i></a>`;
            const edit = `<a href="/templates/${id}/edit" class="btn btn-sm btn-muted" style="padding:.25rem .45rem;" title="Edit"><i class="bi bi-pencil" style="font-size:.8rem;"></i></a>`;
            const del  = `<button onclick="deleteTemplate('${id}')" class="btn btn-sm btn-danger-soft" style="padding:.25rem .45rem;" title="Delete"><i class="bi bi-trash" style="font-size:.8rem;"></i></button>`;
            return `<div class="d-flex gap-1">${view}${edit}${del}</div>`;
          }},
    ],
    order: [[5, 'desc']],
    pageLength: 10,
    language: { search: '', searchPlaceholder: 'Search templates…', zeroRecords: 'No templates found.' },
});

// Filter button click handler
document.querySelectorAll('.cat-filter').forEach(btn => {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.cat-filter').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        activeCat = this.dataset.cat;
        table.draw();
    });
});

function deleteTemplate(id) {
    if (!confirm('Delete this template? This cannot be undone.')) return;
    fetch(`/api/v1/templates/${id}`, {
        method: 'DELETE',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    }).then(r => r.json().then(j => {
        if (r.ok) $('#templatesTable').DataTable().ajax.reload();
        else alert(j.message);
    }));
}
</script>
@endpush
