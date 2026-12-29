@extends('layouts.app')
@section('title', 'Scrims')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Scrims</span>
@endsection

@push('styles')
<style>
    .scrim-name-cell {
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
    #adminScrimsTable th,
    #adminScrimsTable td.tx-nowrap {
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
        <h1 class="page-title">Scrims</h1>
        <p class="page-subtitle">Monitor all organizer scrim series, update statuses, or remove violating series</p>
    </div>
</div>

<div id="adminScrimAlert" class="d-none mb-3"></div>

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
        <table id="adminScrimsTable" class="table table-dark w-100">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Scrim Series</th>
                    <th>Game</th>
                    <th>Organizer</th>
                    <th>Lobbies / Bookings</th>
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
const canEditScrim = @json(auth()->user()?->can(\App\Enums\PermissionEnum::TournamentsEdit->value) ?? false);
const canDeleteScrim = @json(auth()->user()?->can(\App\Enums\PermissionEnum::TournamentsDelete->value) ?? false);
const availableScrimStatuses = @json(array_map(static fn ($s) => $s->value, $statuses));

function escapeScrimHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function showAdminScrimAlert(type, message) {
    const box = document.getElementById('adminScrimAlert');
    const icon = type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill';
    const cls = type === 'success' ? 'tx-alert tx-alert-success' : 'tx-alert tx-alert-danger';
    box.className = `${cls} mb-3`;
    box.innerHTML = `<i class="bi ${icon}"></i> <span>${escapeScrimHtml(message)}</span>`;
    setTimeout(() => {
        if (box.textContent.includes(message)) {
            box.className = 'd-none mb-3';
        }
    }, 5000);
}

function updateScrimCounts(counts) {
    if (!counts) return;
    Object.entries(counts).forEach(([key, value]) => {
        const el = document.getElementById(`count-${key}`);
        if (el) el.textContent = String(value ?? 0);
    });
}

function formatScrimDate(val) {
    if (!val) return '—';
    const date = new Date(val);
    if (Number.isNaN(date.getTime())) return '—';
    return date.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}

function renderScrimStatusBadge(status) {
    if (status === 'active') {
        return '<span class="badge badge-success"><i class="bi bi-broadcast me-1"></i>Active</span>';
    }
    if (status === 'paused') {
        return '<span class="badge" style="background:rgba(245,158,11,.16);color:#fbbf24;"><i class="bi bi-pause-circle me-1"></i>Paused</span>';
    }
    if (status === 'closed') {
        return '<span class="badge" style="background:rgba(59,130,246,.15);color:#60a5fa;"><i class="bi bi-lock me-1"></i>Closed</span>';
    }
    return '<span class="badge badge-muted">Draft</span>';
}

const scrimsTable = $('#adminScrimsTable').DataTable({
    scrollX: true,
    autoWidth: false,
    processing: true,
    serverSide: true,
    ajax: {
        url: '{{ route('admin.scrims.datatable') }}',
        data: d => {
            d.status  = $('#filterStatus').val();
            d.game_id = $('#filterGame').val();
        },
    },
    columns: [
        { data: 'id', name: 'scrim_series.id', width: '48px' },
        {
            data: 'name',
            name: 'scrim_series.name',
            className: 'scrim-name-cell',
            render: (name, type, row) => {
                const mode = escapeScrimHtml((row.mode_value || '').toUpperCase());
                const maxTeams = Number(row.max_teams_per_slot ?? 0);
                return `
                    <div>
                        <div style="font-weight:600;color:var(--text-primary);">${escapeScrimHtml(name)}</div>
                        <div style="font-size:.73rem;color:var(--text-muted);margin-top:2px;">
                            <code>${escapeScrimHtml(row.slug)}</code>
                            ${mode ? `<span class="ms-1">• ${mode}</span>` : ''}
                            ${maxTeams > 0 ? `<span class="ms-1">• ${maxTeams} teams/slot</span>` : ''}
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
            render: v => `<span class="badge badge-muted">${escapeScrimHtml(v)}</span>`
        },
        {
            data: 'organizer_name',
            name: 'organizer_name',
            orderable: false,
            searchable: false,
            className: 'organizer-cell',
            render: (name, type, row) => {
                const org = row.organization_name
                    ? `<div style="font-weight:600;color:var(--text-primary);">${escapeScrimHtml(row.organization_name)}</div>`
                    : '';
                const owner = `<div style="font-size:.75rem;color:var(--text-secondary);">${escapeScrimHtml(name)}</div>`;
                const email = row.organizer_email
                    ? `<div style="font-size:.7rem;color:var(--text-muted);">${escapeScrimHtml(row.organizer_email)}</div>`
                    : '';
                return `${org}${owner}${email}`;
            }
        },
        {
            data: 'sessions_count',
            name: 'sessions_count',
            searchable: false,
            className: 'tx-nowrap',
            render: (sessions, type, row) => `
                <div class="font-monospace" style="font-size:.82rem;">${Number(sessions ?? 0)} lobbies</div>
                <div style="font-size:.7rem;color:var(--text-muted);">${Number(row.bookings_count ?? 0)} booking(s)</div>
            `
        },
        {
            data: 'start_date',
            name: 'scrim_series.start_date',
            className: 'tx-nowrap',
            render: (start, type, row) => `
                <div style="font-size:.78rem;">${formatScrimDate(start)}</div>
                <div style="font-size:.7rem;color:var(--text-muted);">to ${row.end_date ? formatScrimDate(row.end_date) : 'Ongoing'}</div>
            `
        },
        {
            data: 'status_value',
            name: 'scrim_series.status',
            className: 'tx-nowrap',
            render: (status, type, row) => {
                if (!canEditScrim) {
                    return renderScrimStatusBadge(status);
                }
                const options = availableScrimStatuses.map(s =>
                    `<option value="${s}" ${s === status ? 'selected' : ''}>${s.charAt(0).toUpperCase() + s.slice(1)}</option>`
                ).join('');
                return `
                    <div class="d-flex flex-column gap-1">
                        <div>${renderScrimStatusBadge(status)}</div>
                        <select
                            class="status-select-inline js-scrim-status-select"
                            aria-label="Change scrim status"
                            data-id="${Number(row.id)}"
                            data-prev="${escapeScrimHtml(status)}"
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
                    ? `<a href="${escapeScrimHtml(row.public_url)}" target="_blank" rel="noopener" class="btn btn-sm btn-muted" style="padding:.25rem .45rem;" title="View Public Scrim Page"><i class="bi bi-box-arrow-up-right" style="font-size:.8rem;"></i></a>`
                    : '';
                const delBtn = canDeleteScrim
                    ? `<button type="button" data-id="${Number(id)}" data-name="${escapeScrimHtml(row.name)}" class="btn btn-sm btn-danger-soft js-delete-scrim" style="padding:.25rem .45rem;" title="Delete Scrim Series"><i class="bi bi-trash" style="font-size:.8rem;"></i></button>`
                    : '';
                return `<div class="d-flex gap-1 align-items-center">${viewLink}${delBtn}</div>`;
            }
        },
    ],
    order: [[0, 'desc']],
    pageLength: 10,
    language: { search: '', searchPlaceholder: 'Search scrims…', zeroRecords: 'No scrim series found.' },
});

function syncScrimStatusPills(status) {
    document.querySelectorAll('[data-status-pill]').forEach(btn => {
        btn.classList.toggle('active', btn.getAttribute('data-status-pill') === status);
    });
}

document.querySelectorAll('[data-status-pill]').forEach(btn => {
    btn.addEventListener('click', () => {
        const val = btn.getAttribute('data-status-pill') || '';
        $('#filterStatus').val(val);
        syncScrimStatusPills(val);
        scrimsTable.ajax.reload();
    });
});

$('#filterStatus').on('change', function () {
    syncScrimStatusPills($(this).val() || '');
    scrimsTable.ajax.reload();
});

$('#filterGame').on('change', () => scrimsTable.ajax.reload());

$('#btnClearFilters').on('click', () => {
    $('#filterStatus, #filterGame').val('');
    syncScrimStatusPills('');
    scrimsTable.ajax.reload();
});

$('#adminScrimsTable').on('change', '.js-scrim-status-select', function () {
    const id = Number($(this).data('id'));
    changeScrimStatus(id, this);
});

$('#adminScrimsTable').on('click', '.js-delete-scrim', function () {
    const id = Number($(this).data('id'));
    const name = String($(this).attr('data-name') || 'this scrim series');
    deleteScrim(id, name);
});

function changeScrimStatus(id, selectEl) {
    const newStatus = selectEl.value;
    const prevStatus = selectEl.getAttribute('data-prev') || newStatus;

    if (newStatus === prevStatus) return;

    selectEl.disabled = true;

    fetch(`/admin/scrims/${id}/status`, {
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
                showAdminScrimAlert('danger', data.message || 'Failed to update scrim status.');
                return;
            }
            updateScrimCounts(data.statusCounts);
            showAdminScrimAlert('success', data.message || 'Scrim status updated.');
            scrimsTable.ajax.reload(null, false);
        })
        .catch(() => {
            selectEl.value = prevStatus;
            showAdminScrimAlert('danger', 'Network error while updating status.');
        })
        .finally(() => {
            selectEl.disabled = false;
        });
}

function deleteScrim(id, name) {
    if (!confirm(`Delete scrim series "${name}"? This permanently removes all slot templates, lobbies, bookings, matches, standings, and polls.`)) {
        return;
    }

    fetch(`/admin/scrims/${id}`, {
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
                showAdminScrimAlert('danger', data.message || 'Failed to delete scrim series.');
                return;
            }
            updateScrimCounts(data.statusCounts);
            showAdminScrimAlert('success', data.message || 'Scrim series deleted.');
            scrimsTable.ajax.reload(null, false);
        })
        .catch(() => {
            showAdminScrimAlert('danger', 'Network error while deleting scrim series.');
        });
}
</script>
@endpush

