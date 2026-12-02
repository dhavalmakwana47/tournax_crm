@extends('layouts.app')
@section('title', 'Games')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Games</span>
@endsection

@push('styles')
<style>
    .game-name-cell {
        min-width: 170px;
        max-width: 240px;
        white-space: normal;
        word-break: break-word;
    }
    #gamesTable th,
    #gamesTable td.game-nowrap {
        white-space: nowrap;
    }
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Games</h1>
        <p class="page-subtitle">Manage master game list used across tournaments</p>
    </div>
    <div class="page-actions d-flex flex-wrap gap-2">
        <a href="{{ url('/games/create') }}" class="btn btn-accent btn-sm">
            <i class="bi bi-plus-lg me-1"></i> New Game
        </a>
    </div>
</div>

<div class="card-dark p-2 p-sm-3">
    <div class="table-responsive-tx">
        <table id="gamesTable" class="table table-dark w-100">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Game</th>
                    <th>Slug</th>
                    <th>Tournaments</th>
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
const gamesTable = $('#gamesTable').DataTable({
    scrollX: true,
    autoWidth: false,
    processing: true,
    serverSide: true,
    ajax: '{{ url('/games/datatable') }}',
    columns: [
        { data: 'id', name: 'id', visible: false, searchable: false },
        {
            data: 'name',
            name: 'name',
            className: 'game-name-cell',
            render: (v, t, r) => {
                const icon = r.icon_url
                    ? `<img src="${escapeHtml(r.icon_url)}" style="width:28px;height:28px;border-radius:6px;object-fit:cover;margin-right:8px;flex-shrink:0;" onerror="this.style.display='none'">`
                    : `<span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:6px;background:var(--accent-soft);margin-right:8px;flex-shrink:0;"><i class="bi bi-controller" style="color:var(--accent);font-size:.8rem;"></i></span>`;
                return `<div style="display:flex;align-items:center;min-width:0;">${icon}<span style="font-weight:600;">${escapeHtml(v)}</span></div>`;
            }
        },
        {
            data: 'slug',
            name: 'slug',
            className: 'game-nowrap',
            render: v => `<code style="font-size:.75rem;color:var(--text-muted);">${escapeHtml(v)}</code>`
        },
        {
            data: 'tournaments_count',
            name: 'tournaments_count',
            searchable: false,
            className: 'game-nowrap',
            render: v => `<span class="badge badge-muted">${v ?? 0}</span>`
        },
        {
            data: 'is_active',
            name: 'is_active',
            searchable: false,
            className: 'game-nowrap',
            render: v => v
                ? `<span class="badge badge-success"><i class="bi bi-check-circle me-1"></i>Active</span>`
                : `<span class="badge" style="background:rgba(239,68,68,.12);color:#f87171;font-size:.7rem;"><i class="bi bi-x-circle me-1"></i>Inactive</span>`
        },
        {
            data: 'created_at',
            name: 'created_at',
            className: 'game-nowrap',
            render: v => v ? new Date(v).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '—'
        },
        {
            data: 'actions',
            name: 'actions',
            orderable: false,
            searchable: false,
            className: 'game-nowrap',
            render: id => {
                const edit = `<a href="/games/${id}/edit" class="btn btn-sm btn-muted" style="padding:.25rem .45rem;" title="Edit"><i class="bi bi-pencil" style="font-size:.8rem;"></i></a>`;
                const del  = `<button type="button" onclick="deleteGame('${id}')" class="btn btn-sm btn-danger-soft" style="padding:.25rem .45rem;" title="Delete"><i class="bi bi-trash" style="font-size:.8rem;"></i></button>`;
                return `<div class="d-flex gap-1">${edit}${del}</div>`;
            }
        },
    ],
    order: [[1, 'asc']],
    pageLength: 10,
    language: { search: '', searchPlaceholder: 'Search games…', zeroRecords: 'No games found.' },
});

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function deleteGame(id) {
    if (!confirm('Delete this game? This cannot be undone.')) return;
    fetch(`/api/v1/games/${id}`, {
        method: 'DELETE',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': window.csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
    }).then(r => r.json().then(j => {
        if (r.ok) gamesTable.ajax.reload();
        else alert(j.message);
    }));
}
</script>
@endpush
