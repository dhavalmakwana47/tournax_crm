@extends('layouts.app')
@section('title', 'Mobile App Error Logs')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Mobile App Error Logs</span>
@endsection

@push('styles')
<style>
    .log-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 1rem;
        margin-bottom: 1.25rem;
    }
    .log-kpi-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 1rem 1.1rem;
    }
    .log-msg-cell {
        max-width: 340px;
        white-space: normal;
        word-break: break-word;
        line-height: 1.35;
    }
    .log-trace-box {
        background: #090c12;
        border: 1px solid var(--border);
        border-radius: 10px;
        color: #e2e8f0;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: .78rem;
        line-height: 1.5;
        max-height: 360px;
        overflow: auto;
        padding: 1rem;
        white-space: pre-wrap;
        word-break: break-word;
    }
    .log-meta-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: .75rem;
    }
    .log-meta-item {
        background: var(--bg);
        border: 1px solid var(--border);
        border-radius: 8px;
        padding: .6rem .75rem;
    }
    .log-meta-label {
        font-size: .68rem;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: var(--text-secondary);
        font-weight: 600;
    }
    .log-meta-val {
        font-size: .85rem;
        color: #f8fafc;
        word-break: break-word;
        margin-top: .15rem;
    }
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Mobile App Error Logs</h1>
        <p class="page-subtitle">Browse, inspect stack traces, filter, and delete error reports sent from the Flutter mobile app (<code>/api/v1/log-error</code>)</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <button type="button" id="btnBulkDelete" class="btn btn-sm btn-danger d-none">
            <i class="bi bi-trash3 me-1"></i> Delete Selected (<span id="selectedCount">0</span>)
        </button>
        <button type="button" id="btnClearLogs" class="btn btn-sm btn-outline-danger">
            <i class="bi bi-trash me-1"></i> <span id="clearBtnLabel">Clear All Logs</span>
        </button>
        <button type="button" id="btnRefreshLogs" class="btn btn-muted btn-sm">
            <i class="bi bi-arrow-clockwise me-1"></i> Refresh
        </button>
    </div>
</div>

<div id="logFeedback" class="tx-alert mb-3 d-none">
    <i id="logFeedbackIcon" class="bi bi-check-circle-fill"></i>
    <span id="logFeedbackText"></span>
</div>

{{-- Summary KPI Cards --}}
<div class="log-kpi-grid">
    <div class="log-kpi-card">
        <div class="small text-secondary fw-semibold">Total App Logs</div>
        <div class="fs-4 fw-bold text-white font-monospace mt-1" id="kpiTotal">{{ number_format($metrics['total']) }}</div>
        <div class="small text-secondary">Stored in <code>app_error_logs</code></div>
    </div>
    <div class="log-kpi-card">
        <div class="small text-secondary fw-semibold">Reported Today</div>
        <div class="fs-4 fw-bold text-warning font-monospace mt-1" id="kpiToday">{{ number_format($metrics['today']) }}</div>
        <div class="small text-secondary">Since 00:00 server time</div>
    </div>
    <div class="log-kpi-card">
        <div class="small text-secondary fw-semibold">Last 7 Days</div>
        <div class="fs-4 fw-bold text-info font-monospace mt-1" id="kpiLast7">{{ number_format($metrics['last7Days']) }}</div>
        <div class="small text-secondary">Matches dashboard alert count</div>
    </div>
    <div class="log-kpi-card">
        <div class="small text-secondary fw-semibold">Platforms / Versions</div>
        <div class="fs-4 fw-bold text-white font-monospace mt-1">
            {{ count($platforms) }} <span class="fs-6 text-secondary fw-normal">/ {{ count($versions) }}</span>
        </div>
        <div class="small text-secondary">Distinct seen in logs</div>
    </div>
</div>

{{-- Filter Bar --}}
<div class="card-dark p-3 mb-3">
    <div class="d-flex flex-wrap gap-3 align-items-end justify-content-between">
        <div class="d-flex flex-wrap gap-2 align-items-end">
            <div>
                <label for="filterPlatform" class="form-label mb-1" style="font-size:.75rem;">Platform</label>
                <select id="filterPlatform" class="form-control" style="min-width:150px;">
                    <option value="">All Platforms</option>
                    @foreach($platforms as $platform)
                        <option value="{{ $platform }}">{{ $platform }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filterVersion" class="form-label mb-1" style="font-size:.75rem;">App Version</label>
                <select id="filterVersion" class="form-control" style="min-width:150px;">
                    <option value="">All Versions</option>
                    @foreach($versions as $version)
                        <option value="{{ $version }}">{{ $version }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filterDateFrom" class="form-label mb-1" style="font-size:.75rem;">From Date</label>
                <input type="date" id="filterDateFrom" class="form-control">
            </div>
            <div>
                <label for="filterDateTo" class="form-label mb-1" style="font-size:.75rem;">To Date</label>
                <input type="date" id="filterDateTo" class="form-control">
            </div>
            <button type="button" id="btnClearFilters" class="btn btn-muted btn-sm" style="height:38px;">Clear</button>
        </div>
        <span class="small text-secondary">Server-side paginated &amp; searchable</span>
    </div>
</div>

{{-- Logs DataTable --}}
<div class="card-dark p-2 p-sm-3">
    <div class="table-responsive-tx">
        <table id="adminAppLogsTable" class="table table-dark w-100">
            <thead>
                <tr>
                    <th style="width:36px;">
                        <input type="checkbox" id="checkAllLogs" class="form-check-input" aria-label="Select all visible logs">
                    </th>
                    <th>#</th>
                    <th>User</th>
                    <th>Error Message</th>
                    <th>Platform / Version</th>
                    <th>Device &amp; Route</th>
                    <th>Date</th>
                    <th style="width:120px;">Actions</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

{{-- Log Detail & Stack Trace Modal --}}
<div class="modal fade" id="appLogDetailModal" tabindex="-1" aria-labelledby="appLogDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="background:var(--surface);border:1px solid var(--border);color:#f1f5f9;">
            <div class="modal-header" style="border-bottom:1px solid var(--border);">
                <h5 class="modal-title fw-bold" id="appLogDetailTitle">
                    <i class="bi bi-bug-fill text-danger me-2"></i>Error Log Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="log-meta-grid mb-3">
                    <div class="log-meta-item">
                        <div class="log-meta-label">Log ID</div>
                        <div class="log-meta-val font-monospace" id="detailId">—</div>
                    </div>
                    <div class="log-meta-item">
                        <div class="log-meta-label">User</div>
                        <div class="log-meta-val" id="detailUser">—</div>
                    </div>
                    <div class="log-meta-item">
                        <div class="log-meta-label">Platform</div>
                        <div class="log-meta-val" id="detailPlatform">—</div>
                    </div>
                    <div class="log-meta-item">
                        <div class="log-meta-label">App Version</div>
                        <div class="log-meta-val font-monospace" id="detailVersion">—</div>
                    </div>
                    <div class="log-meta-item">
                        <div class="log-meta-label">Device</div>
                        <div class="log-meta-val" id="detailDevice">—</div>
                    </div>
                    <div class="log-meta-item">
                        <div class="log-meta-label">Timestamp</div>
                        <div class="log-meta-val font-monospace" id="detailDate">—</div>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="log-meta-label mb-1">Route / Screen</div>
                    <div class="log-meta-item font-monospace small" id="detailRoute">—</div>
                </div>

                <div class="mb-3">
                    <div class="log-meta-label mb-1">Error Message</div>
                    <div class="log-meta-item text-danger fw-semibold" id="detailMessage">—</div>
                </div>

                <div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="log-meta-label">Stack Trace</span>
                        <button type="button" id="btnCopyTrace" class="btn btn-muted btn-sm py-0 px-2">
                            <i class="bi bi-clipboard me-1"></i>Copy
                        </button>
                    </div>
                    <pre class="log-trace-box mb-0" id="detailStackTrace">No stack trace attached.</pre>
                </div>
            </div>
            <div class="modal-footer" style="border-top:1px solid var(--border);">
                <button type="button" id="btnModalDelete" class="btn btn-danger btn-sm">
                    <i class="bi bi-trash3 me-1"></i> Delete This Log
                </button>
                <button type="button" class="btn btn-muted btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function escapeLogHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

$(function () {
    const csrfToken = $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}';
    const selectedIds = new Set();
    let activeDetailId = null;
    const detailModalEl = document.getElementById('appLogDetailModal');
    const detailModal = detailModalEl ? new bootstrap.Modal(detailModalEl) : null;

    function getFilters() {
        return {
            platform: $('#filterPlatform').val() || '',
            app_version: $('#filterVersion').val() || '',
            date_from: $('#filterDateFrom').val() || '',
            date_to: $('#filterDateTo').val() || '',
        };
    }

    function hasActiveFilters() {
        const f = getFilters();
        return Boolean(f.platform || f.app_version || f.date_from || f.date_to);
    }

    function refreshClearButtonLabel() {
        $('#clearBtnLabel').text(hasActiveFilters() ? 'Clear Filtered Logs' : 'Clear All Logs');
    }

    function updateMetrics(metrics) {
        if (!metrics) return;
        $('#kpiTotal').text(Number(metrics.total || 0).toLocaleString());
        $('#kpiToday').text(Number(metrics.today || 0).toLocaleString());
        $('#kpiLast7').text(Number(metrics.last7Days || 0).toLocaleString());
    }

    function showFeedback(message, isError = false) {
        const $box = $('#logFeedback');
        $box.removeClass('d-none tx-alert-success tx-alert-danger')
            .addClass(isError ? 'tx-alert-danger' : 'tx-alert-success');
        $('#logFeedbackIcon').attr('class', isError ? 'bi bi-exclamation-circle-fill' : 'bi bi-check-circle-fill');
        $('#logFeedbackText').text(message);
    }

    function syncSelectionUI() {
        const count = selectedIds.size;
        $('#selectedCount').text(count);
        $('#btnBulkDelete').toggleClass('d-none', count === 0);

        const $rows = $('.log-row-check');
        if ($rows.length === 0) {
            $('#checkAllLogs').prop('checked', false);
            return;
        }
        const checkedCount = $rows.filter(':checked').length;
        $('#checkAllLogs').prop('checked', checkedCount > 0 && checkedCount === $rows.length);
    }

    const table = $('#adminAppLogsTable').DataTable({
        processing: true,
        serverSide: true,
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        order: [[1, 'desc']],
        ajax: {
            url: '{{ route('admin.app-logs.datatable') }}',
            data: function (d) {
                const f = getFilters();
                d.platform = f.platform;
                d.app_version = f.app_version;
                d.date_from = f.date_from;
                d.date_to = f.date_to;
            },
        },
        columns: [
            {
                data: 'id',
                orderable: false,
                searchable: false,
                className: 'text-center',
                render: function (id) {
                    const checked = selectedIds.has(Number(id)) ? 'checked' : '';
                    return `<input type="checkbox" class="form-check-input log-row-check" value="${Number(id)}" ${checked} aria-label="Select log #${Number(id)}">`;
                },
            },
            { data: 'id', name: 'id', width: '60px', className: 'font-monospace small' },
            {
                data: 'user_display',
                name: 'user_email',
                render: function (data, type, row) {
                    return `<div class="fw-semibold text-white">${escapeLogHtml(data)}</div><div class="small text-secondary">${escapeLogHtml(row.email_display)}</div>`;
                },
            },
            {
                data: 'error_message',
                name: 'error_message',
                render: function (data, type, row) {
                    const stackBadge = row.has_stack
                        ? '<span class="badge bg-secondary bg-opacity-25 text-light ms-1">Stack</span>'
                        : '';
                    return `<div class="log-msg-cell text-danger small fw-semibold">${escapeLogHtml(row.message_preview)}${stackBadge}</div>`;
                },
            },
            {
                data: 'platform',
                name: 'platform',
                render: function (data, type, row) {
                    const plat = data ? escapeLogHtml(data) : '—';
                    const ver = row.app_version ? `v${escapeLogHtml(row.app_version)}` : '—';
                    return `<span class="badge bg-info bg-opacity-25 text-info">${plat}</span><div class="small font-monospace text-secondary mt-1">${ver}</div>`;
                },
            },
            {
                data: 'device',
                name: 'device',
                render: function (data, type, row) {
                    const route = row.url_or_route ? `<div class="small font-monospace text-secondary text-truncate" style="max-width:210px;" title="${escapeLogHtml(row.url_or_route)}">${escapeLogHtml(row.url_or_route)}</div>` : '';
                    return `<div class="small text-light">${escapeLogHtml(data || '—')}</div>${route}`;
                },
            },
            { data: 'created_label', name: 'created_at', className: 'text-nowrap small text-secondary font-monospace' },
            {
                data: 'id',
                orderable: false,
                searchable: false,
                className: 'text-nowrap',
                render: function (id) {
                    const num = Number(id);
                    return `
                        <button type="button" class="btn btn-sm btn-muted btn-view-log me-1" data-id="${num}" title="View full message & stack trace">
                            <i class="bi bi-eye"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger btn-delete-log" data-id="${num}" title="Delete log">
                            <i class="bi bi-trash3"></i>
                        </button>
                    `;
                },
            },
        ],
        drawCallback: function () {
            syncSelectionUI();
        },
    });

    $('#filterPlatform, #filterVersion, #filterDateFrom, #filterDateTo').on('change', function () {
        refreshClearButtonLabel();
        table.ajax.reload();
    });

    $('#btnClearFilters').on('click', function () {
        $('#filterPlatform, #filterVersion, #filterDateFrom, #filterDateTo').val('');
        refreshClearButtonLabel();
        table.ajax.reload();
    });

    $('#btnRefreshLogs').on('click', function () {
        table.ajax.reload(null, false);
    });

    $('#checkAllLogs').on('change', function () {
        const isChecked = this.checked;
        $('.log-row-check').each(function () {
            const id = Number(this.value);
            this.checked = isChecked;
            if (isChecked) selectedIds.add(id);
            else selectedIds.delete(id);
        });
        syncSelectionUI();
    });

    $('#adminAppLogsTable').on('change', '.log-row-check', function () {
        const id = Number(this.value);
        if (this.checked) selectedIds.add(id);
        else selectedIds.delete(id);
        syncSelectionUI();
    });

    $('#adminAppLogsTable').on('click', '.btn-view-log', function () {
        const id = Number($(this).data('id'));
        $.getJSON(`{{ url('/admin/app-logs') }}/${id}`)
            .done(function (res) {
                const d = res.data;
                activeDetailId = d.id;
                $('#detailId').text(`#${d.id}`);
                $('#detailUser').text(`${d.user_name} (${d.user_email})`);
                $('#detailPlatform').text(d.platform);
                $('#detailVersion').text(d.app_version);
                $('#detailDevice').text(d.device);
                $('#detailDate').text(d.created_label);
                $('#detailRoute').text(d.url_or_route);
                $('#detailMessage').text(d.error_message);
                $('#detailStackTrace').text(d.stack_trace || 'No stack trace attached.');
                detailModal?.show();
            })
            .fail(function (xhr) {
                showFeedback(xhr.responseJSON?.message || 'Unable to load log details.', true);
            });
    });

    $('#btnCopyTrace').on('click', function () {
        const text = $('#detailStackTrace').text();
        if (!navigator.clipboard) return;
        navigator.clipboard.writeText(text).then(() => {
            showFeedback('Stack trace copied to clipboard.');
        });
    });

    function deleteSingleLog(id, closeModal = false) {
        if (!window.confirm(`Delete app error log #${id}? This cannot be undone.`)) return;

        $.ajax({
            url: `{{ url('/admin/app-logs') }}/${id}`,
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken },
        })
            .done(function (res) {
                selectedIds.delete(Number(id));
                updateMetrics(res.metrics);
                showFeedback(res.message || 'Log deleted.');
                if (closeModal) detailModal?.hide();
                table.ajax.reload(null, false);
            })
            .fail(function (xhr) {
                showFeedback(xhr.responseJSON?.message || 'Failed to delete log.', true);
            });
    }

    $('#adminAppLogsTable').on('click', '.btn-delete-log', function () {
        deleteSingleLog(Number($(this).data('id')));
    });

    $('#btnModalDelete').on('click', function () {
        if (activeDetailId) deleteSingleLog(activeDetailId, true);
    });

    $('#btnBulkDelete').on('click', function () {
        const ids = Array.from(selectedIds);
        if (ids.length === 0) return;
        if (!window.confirm(`Delete ${ids.length} selected app error log(s)? This cannot be undone.`)) return;

        $.ajax({
            url: '{{ route('admin.app-logs.bulk-delete') }}',
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken },
            data: { ids: ids },
        })
            .done(function (res) {
                selectedIds.clear();
                updateMetrics(res.metrics);
                showFeedback(res.message || 'Selected logs deleted.');
                table.ajax.reload(null, false);
            })
            .fail(function (xhr) {
                showFeedback(xhr.responseJSON?.message || 'Failed to delete selected logs.', true);
            });
    });

    $('#btnClearLogs').on('click', function () {
        const filtered = hasActiveFilters();
        const promptText = filtered
            ? 'Delete ALL app error logs matching the current filters? This cannot be undone.'
            : 'Delete ALL mobile app error logs? This cannot be undone.';
        if (!window.confirm(promptText)) return;

        $.ajax({
            url: '{{ route('admin.app-logs.clear') }}',
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken },
            data: getFilters(),
        })
            .done(function (res) {
                selectedIds.clear();
                updateMetrics(res.metrics);
                showFeedback(res.message || 'Logs cleared.');
                table.ajax.reload();
            })
            .fail(function (xhr) {
                showFeedback(xhr.responseJSON?.message || 'Failed to clear logs.', true);
            });
    });
});
</script>
@endpush

