@extends('layouts.app')
@section('title', 'Tournaments')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Tournaments</span>
@endsection

@push('styles')
<style>
    .tournament-name-cell {
        min-width: 210px;
        max-width: 280px;
        white-space: normal;
        word-break: break-word;
    }
    .organizer-cell {
        min-width: 170px;
        max-width: 230px;
        white-space: normal;
        word-break: break-word;
    }
    #adminTournamentsTable th,
    #adminTournamentsTable td.tx-nowrap {
        white-space: nowrap;
    }
    .status-pill-btn {
        background: var(--surface);
        border: 1px solid var(--border);
        color: var(--text-secondary);
        border-radius: 999px;
        padding: .35rem .8rem;
        font-size: .78rem;
        font-weight: 600;
        transition: all .15s ease;
    }
    .status-pill-btn:hover,
    .status-pill-btn.active {
        border-color: var(--accent);
        color: var(--text-primary);
        background: var(--accent-soft);
    }
    .status-select-inline {
        background-color: var(--bg);
        color: var(--text-primary);
        border: 1px solid var(--border);
        border-radius: 6px;
        font-size: .75rem;
        padding: .25rem .45rem;
        min-width: 112px;
    }
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Tournaments</h1>
        <p class="page-subtitle">Monitor all organizer tournaments, update statuses, or remove violating events</p>
    </div>
</div>

<div id="adminTournamentAlert" class="d-none mb-3"></div>

{{-- Quick Status Filter Pills --}}
<div class="d-flex flex-wrap gap-2 mb-3">
    <button type="button" class="status-pill-btn active" data-status-pill="">
        All <span class="badge badge-muted ms-1" id="count-all">{{ $statusCounts['all'] ?? 0 }}</span>
    </button>
    @foreach($statuses as $statusEnum)
        <button type="button" class="status-pill-btn" data-status-pill="{{ $statusEnum->value }}">
            {{ ucfirst($statusEnum->value) }}
            <span class="badge badge-muted ms-1" id="count-{{ $statusEnum->value }}">{{ $statusCounts[$statusEnum->value] ?? 0 }}</span>
        </button>
    @endforeach
</div>

{{-- Filters --}}
<div class="card-dark p-3 mb-3">
    <div class="d-flex flex-wrap gap-2 align-items-end">
        <div>
            <label for="filterStatus" class="form-label mb-1" style="font-size:.75rem;">Status</label>
            <select id="filterStatus" class="form-control" style="min-width:155px;">
                <option value="">All Statuses</option>
                @foreach($statuses as $statusEnum)
                    <option value="{{ $statusEnum->value }}">{{ ucfirst($statusEnum->value) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filterGame" class="form-label mb-1" style="font-size:.75rem;">Game</label>
            <select id="filterGame" class="form-control" style="min-width:170px;">
                <option value="">All Games</option>
                @foreach($games as $game)
                    <option value="{{ $game->id }}">{{ $game->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="button" id="btnClearFilters" class="btn btn-muted btn-sm" style="height:38px;">Clear</button>
    </div>
</div>

{{-- DataTable --}}
<div class="card-dark p-2 p-sm-3">
    <div class="table-responsive-tx">
        <table id="adminTournamentsTable" class="table table-dark w-100">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tournament</th>
                    <th>Game</th>
                    <th>Organizer</th>
                    <th>Squads</th>
                    <th>Schedule</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
const canEditTournament = @json(auth()->user()?->can(\App\Enums\PermissionEnum::TournamentsEdit->value) ?? false);
const canDeleteTournament = @json(auth()->user()?->can(\App\Enums\PermissionEnum::TournamentsDelete->value) ?? false);
const availableStatuses = @json(array_map(static fn ($s) => $s->value, $statuses));

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function showAdminAlert(type, message) {
    const box = document.getElementById('adminTournamentAlert');
    const icon = type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill';
    const cls = type === 'success' ? 'tx-alert tx-alert-success' : 'tx-alert tx-alert-danger';
    box.className = `${cls} mb-3`;
    box.innerHTML = `<i class="bi ${icon}"></i> <span>${escapeHtml(message)}</span>`;
    setTimeout(() => {
        if (box.textContent.includes(message)) {
            box.className = 'd-none mb-3';
        }
    }, 5000);
}

function updateCounts(counts) {
    if (!counts) return;
    Object.entries(counts).forEach(([key, value]) => {
        const el = document.getElementById(`count-${key}`);
        if (el) el.textContent = String(value ?? 0);
    });
}

function formatDate(val) {
    if (!val) return '—';
    const date = new Date(val);
    if (Number.isNaN(date.getTime())) return '—';
    return date.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}

function renderStatusBadge(status) {
    if (status === 'live') {
        return '<span class="badge" style="background:rgba(239,68,68,.15);color:#f87171;"><i class="bi bi-broadcast me-1"></i>Live</span>';
    }
    if (status === 'published') {
        return '<span class="badge badge-success"><i class="bi bi-globe2 me-1"></i>Published</span>';
    }
    if (status === 'completed') {
        return '<span class="badge" style="background:rgba(59,130,246,.15);color:#60a5fa;"><i class="bi bi-check2-all me-1"></i>Completed</span>';
    }
    return '<span class="badge badge-muted">Draft</span>';
}

const tournamentsTable = $('#adminTournamentsTable').DataTable({
    scrollX: true,
    autoWidth: false,
    processing: true,
    serverSide: true,
    ajax: {
        url: '{{ route('admin.tournaments.datatable') }}',
        data: d => {
            d.status  = $('#filterStatus').val();
            d.game_id = $('#filterGame').val();
        },
    },
    columns: [
        { data: 'id', name: 'tournaments.id', width: '48px' },
        {
            data: 'name',
            name: 'tournaments.name',
            className: 'tournament-name-cell',
            render: (name, type, row) => {
                const mode = escapeHtml((row.mode_value || '').toUpperCase());
                const stages = Number(row.stages_count ?? 0);
                return `
                    <div>
                        <div style="font-weight:600;color:var(--text-primary);">${escapeHtml(name)}</div>
                        <div style="font-size:.73rem;color:var(--text-muted);margin-top:2px;">
                            <code>${escapeHtml(row.slug)}</code>
                            ${mode ? `<span class="ms-1">• ${mode}</span>` : ''}
                            <span class="ms-1">• ${stages} stage(s)</span>
                        </div>
                    </div>
                `;
            }
        },
        {
            data: 'game_name',
            name: 'game_name',
            orderable: false,
            searchable: false,
            className: 'tx-nowrap',
            render: v => `<span class="badge badge-muted">${escapeHtml(v)}</span>`
        },
        {
            data: 'organizer_name',
            name: 'organizer_name',
            orderable: false,
            searchable: false,
            className: 'organizer-cell',
            render: (name, type, row) => {
                const org = row.organization_name
                    ? `<div style="font-weight:600;color:var(--text-primary);">${escapeHtml(row.organization_name)}</div>`
                    : '';
                const owner = `<div style="font-size:.75rem;color:var(--text-secondary);">${escapeHtml(name)}</div>`;
                const email = row.organizer_email
                    ? `<div style="font-size:.7rem;color:var(--text-muted);">${escapeHtml(row.organizer_email)}</div>`
                    : '';
                return `${org}${owner}${email}`;
            }
        },
        {
            data: 'tournament_teams_count',
            name: 'tournament_teams_count',
            searchable: false,
            className: 'tx-nowrap',
            render: (count, type, row) => `<span class="font-monospace">${Number(count ?? 0)} / ${Number(row.max_teams ?? 0)}</span>`
        },
        {
            data: 'start_date',
            name: 'tournaments.start_date',
            className: 'tx-nowrap',
            render: (start, type, row) => `
                <div style="font-size:.78rem;">${formatDate(start)}</div>
                <div style="font-size:.7rem;color:var(--text-muted);">to ${formatDate(row.end_date)}</div>
            `
        },
        {
            data: 'status_value',
            name: 'tournaments.status',
            className: 'tx-nowrap',
            render: (status, type, row) => {
                if (!canEditTournament) {
                    return renderStatusBadge(status);
                }
                const options = availableStatuses.map(s =>
                    `<option value="${s}" ${s === status ? 'selected' : ''}>${s.charAt(0).toUpperCase() + s.slice(1)}</option>`
                ).join('');
                return `
                    <div class="d-flex flex-column gap-1">
                        <div>${renderStatusBadge(status)}</div>
                        <select
                            class="status-select-inline js-status-select"
                            aria-label="Change tournament status"
                            data-id="${Number(row.id)}"
                            data-prev="${escapeHtml(status)}"
                        >${options}</select>
                    </div>
                `;
            }
        },
        {
            data: 'actions',
            name: 'actions',
            orderable: false,
            searchable: false,
            className: 'tx-nowrap',
            render: (id, type, row) => {
                const viewLink = row.status_value !== 'draft' && row.public_url
                    ? `<a href="${escapeHtml(row.public_url)}" target="_blank" rel="noopener" class="btn btn-sm btn-muted" style="padding:.25rem .45rem;" title="View Public Page"><i class="bi bi-box-arrow-up-right" style="font-size:.8rem;"></i></a>`
                    : '';
                const delBtn = canDeleteTournament
                    ? `<button type="button" data-id="${Number(id)}" data-name="${escapeHtml(row.name)}" class="btn btn-sm btn-danger-soft js-delete-tournament" style="padding:.25rem .45rem;" title="Delete Tournament"><i class="bi bi-trash" style="font-size:.8rem;"></i></button>`
                    : '';
                return `<div class="d-flex gap-1 align-items-center">${viewLink}${delBtn}</div>`;
            }
        },
    ],
    order: [[0, 'desc']],
    pageLength: 10,
    language: { search: '', searchPlaceholder: 'Search tournaments…', zeroRecords: 'No tournaments found.' },
});

function syncStatusPills(status) {
    document.querySelectorAll('[data-status-pill]').forEach(btn => {
        btn.classList.toggle('active', btn.getAttribute('data-status-pill') === status);
    });
}

document.querySelectorAll('[data-status-pill]').forEach(btn => {
    btn.addEventListener('click', () => {
        const val = btn.getAttribute('data-status-pill') || '';
        $('#filterStatus').val(val);
        syncStatusPills(val);
        tournamentsTable.ajax.reload();
    });
});

$('#filterStatus').on('change', function () {
    syncStatusPills($(this).val() || '');
    tournamentsTable.ajax.reload();
});

$('#filterGame').on('change', () => tournamentsTable.ajax.reload());

$('#btnClearFilters').on('click', () => {
    $('#filterStatus, #filterGame').val('');
    syncStatusPills('');
    tournamentsTable.ajax.reload();
});

$('#adminTournamentsTable').on('change', '.js-status-select', function () {
    const id = Number($(this).data('id'));
    changeTournamentStatus(id, this);
});

$('#adminTournamentsTable').on('click', '.js-delete-tournament', function () {
    const id = Number($(this).data('id'));
    const name = String($(this).attr('data-name') || 'this tournament');
    deleteTournament(id, name);
});

function changeTournamentStatus(id, selectEl) {
    const newStatus = selectEl.value;
    const prevStatus = selectEl.getAttribute('data-prev') || newStatus;

    if (newStatus === prevStatus) return;

    selectEl.disabled = true;

    fetch(`/admin/tournaments/${id}/status`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': window.csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({ status: newStatus }),
    })
        .then(res => res.json().then(data => ({ ok: res.ok, data })))
        .then(({ ok, data }) => {
            if (!ok || !data.success) {
                selectEl.value = prevStatus;
                showAdminAlert('danger', data.message || 'Failed to update tournament status.');
                return;
            }
            updateCounts(data.statusCounts);
            showAdminAlert('success', data.message || 'Tournament status updated.');
            tournamentsTable.ajax.reload(null, false);
        })
        .catch(() => {
            selectEl.value = prevStatus;
            showAdminAlert('danger', 'Network error while updating status.');
        })
        .finally(() => {
            selectEl.disabled = false;
        });
}

function deleteTournament(id, name) {
    if (!confirm(`Delete tournament "${name}"? This permanently removes all stages, matches, teams, and leaderboards.`)) {
        return;
    }

    fetch(`/admin/tournaments/${id}`, {
        method: 'DELETE',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': window.csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
    })
        .then(res => res.json().then(data => ({ ok: res.ok, data })))
        .then(({ ok, data }) => {
            if (!ok || !data.success) {
                showAdminAlert('danger', data.message || 'Failed to delete tournament.');
                return;
            }
            updateCounts(data.statusCounts);
            showAdminAlert('success', data.message || 'Tournament deleted.');
            tournamentsTable.ajax.reload(null, false);
        })
        .catch(() => {
            showAdminAlert('danger', 'Network error while deleting tournament.');
        });
}
</script>
@endpush
