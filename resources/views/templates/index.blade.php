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
        <p class="page-subtitle">Manage, import, and export graphic templates used in tournaments &amp; scrims</p>
    </div>
    <div class="page-actions d-flex flex-wrap align-items-center gap-2">
        <button id="exportSelectedBtn" type="button" class="btn btn-muted btn-sm d-none" onclick="exportSelected()">
            <i class="bi bi-check2-square me-1"></i> Export Selected (<span id="selectedCount">0</span>)
        </button>

        <div class="dropdown">
            <button class="btn btn-muted btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-download me-1"></i> Export
            </button>
            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-dark">
                <li>
                    <a class="dropdown-item" href="{{ route('templates.export') }}">
                        <i class="bi bi-collection me-2"></i>All Templates (.json)
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="{{ route('templates.export', ['category_type' => 'slot_list']) }}">
                        <i class="bi bi-grid me-2"></i>Slot List Templates
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="{{ route('templates.export', ['category_type' => 'leaderboard']) }}">
                        <i class="bi bi-bar-chart me-2"></i>Leaderboard Templates
                    </a>
                </li>
            </ul>
        </div>

        @can('templates.create')
        <button type="button" class="btn btn-muted btn-sm" data-bs-toggle="modal" data-bs-target="#importTemplatesModal">
            <i class="bi bi-upload me-1"></i> Import JSON
        </button>
        <a href="{{ url('/templates/create') }}" class="btn btn-accent btn-sm">
            <i class="bi bi-plus-lg me-1"></i> New Template
        </a>
        @endcan
    </div>
</div>

<div class="card-dark p-3">
    {{-- Category Filter --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span style="font-size:.75rem;color:var(--text-muted);font-weight:600;">Category:</span>
            <button class="cat-filter btn btn-sm btn-muted active" data-cat="all">All</button>
            <button class="cat-filter btn btn-sm btn-muted" data-cat="slot_list">
                <i class="bi bi-grid me-1"></i>Slot List
            </button>
            <button class="cat-filter btn btn-sm btn-muted" data-cat="leaderboard">
                <i class="bi bi-bar-chart me-1"></i>Leaderboard
            </button>
        </div>
        <span style="font-size:.75rem;color:var(--text-muted);">
            Exported files use portable JSON format (schema v1).
        </span>
    </div>
    <div class="table-responsive-tx">
        <table id="templatesTable" class="table table-dark w-100">
            <thead>
                <tr>
                    <th style="width:32px;">
                        <input type="checkbox" id="selectAllTemplates" class="form-check-input" title="Select all visible templates">
                    </th>
                    <th style="width:72px;">ID</th>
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

@can('templates.create')
{{-- Import Templates Modal --}}
<div class="modal fade" id="importTemplatesModal" tabindex="-1" aria-labelledby="importTemplatesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="background:var(--surface-1,#14141f);border:1px solid var(--border,#272738);color:var(--text-primary,#f4f4f5);">
            <div class="modal-header" style="border-bottom:1px solid var(--border,#272738);">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="importTemplatesModalLabel">
                        <i class="bi bi-upload me-2" style="color:var(--accent);"></i>Import Templates
                    </h5>
                    <small style="color:var(--text-muted);">
                        Supports exported template bundles, single template JSON, or raw Flutter canvas JSON (with <code>layers</code>).
                    </small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="importTemplatesForm">
                @csrf
                <div class="modal-body d-flex flex-column gap-3">
                    <div id="importFeedback" class="d-none"></div>

                    {{-- Source Mode Tabs --}}
                    <ul class="nav nav-pills gap-2" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active btn-sm" id="import-file-tab" data-bs-toggle="pill" data-bs-target="#import-file-pane" type="button" role="tab">
                                <i class="bi bi-file-earmark-code me-1"></i>Upload JSON File
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link btn-sm" id="import-paste-tab" data-bs-toggle="pill" data-bs-target="#import-paste-pane" type="button" role="tab">
                                <i class="bi bi-clipboard-data me-1"></i>Paste JSON
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="import-file-pane" role="tabpanel">
                            <label class="form-label small fw-semibold">Template JSON File (.json, max 10 MB)</label>
                            <input type="file" name="file" id="importFileInput" accept=".json,application/json,text/plain" class="form-control">
                        </div>
                        <div class="tab-pane fade" id="import-paste-pane" role="tabpanel">
                            <label class="form-label small fw-semibold">Paste JSON Payload</label>
                            <textarea name="payload" id="importPayloadInput" rows="7" class="form-control font-monospace" style="font-size:.78rem;" placeholder='{"schema_version":1,"templates":[...]}'></textarea>
                        </div>
                    </div>

                    <div class="row g-3 pt-1">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Duplicate Handling</label>
                            <select name="duplicate_mode" class="form-select">
                                <option value="create_copy" selected>Create Copy (Recommended)</option>
                                <option value="skip">Skip Existing</option>
                                <option value="overwrite">Overwrite Existing</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Default Name <span style="color:var(--text-muted);font-weight:400;">(optional)</span></label>
                            <input type="text" name="default_name" maxlength="255" class="form-control" placeholder="For raw canvas JSON">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Default Category <span style="color:var(--text-muted);font-weight:400;">(optional)</span></label>
                            <select name="default_category" class="form-select">
                                <option value="">Use JSON value</option>
                                @foreach($categoryTypes as $cat)
                                    <option value="{{ $cat->value }}">{{ ucwords(str_replace('_', ' ', $cat->value)) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-footer" style="border-top:1px solid var(--border,#272738);">
                    <button type="button" class="btn btn-muted btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="submit" id="importSubmitBtn" class="btn btn-accent btn-sm">
                        <i class="bi bi-upload me-1"></i> Import Templates
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@endsection

@push('scripts')
<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
let activeCat = 'all';
const selectedIds = new Set();

function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, ch => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[ch]));
}

function updateSelectedUi() {
    const count = selectedIds.size;
    const btn = document.getElementById('exportSelectedBtn');
    const countEl = document.getElementById('selectedCount');
    if (!btn || !countEl) return;
    countEl.textContent = String(count);
    btn.classList.toggle('d-none', count === 0);
}

// Client-side category filter (column index 3 is category_type)
$.fn.dataTable.ext.search.push((settings, data) => {
    if (settings.nTable.id !== 'templatesTable') return true;
    if (activeCat === 'all') return true;
    return data[3].toLowerCase().includes(activeCat);
});

const table = $('#templatesTable').DataTable({
    responsive: true,
    processing: true,
    serverSide: false,
    ajax: '{{ url('/templates/datatable') }}',
    columns: [
        { data: 'id', name: 'select', orderable: false, searchable: false, width: '32px',
          render: id => {
            const checked = selectedIds.has(Number(id)) ? 'checked' : '';
            return `<input type="checkbox" class="form-check-input tpl-select" value="${id}" ${checked}>`;
          }},
        { data: 'id',            name: 'id',            width: '72px',
          render: (v, type) => (type === 'sort' || type === 'type' ? Number(v) : `<span style="font-family:monospace;font-size:.82rem;color:var(--text-muted);">#${Number(v)}</span>`) },
        { data: 'name',          name: 'name',
          render: (v, t, r) => {
            const safeName = escapeHtml(v);
            const thumb = r.thumbnail
                ? `<img src="${escapeHtml(r.thumbnail)}" style="width:36px;height:36px;border-radius:6px;object-fit:cover;margin-right:8px;vertical-align:middle;" onerror="this.style.display='none'">`
                : `<span style="display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:6px;background:var(--accent-soft);margin-right:8px;vertical-align:middle;"><i class="bi bi-image" style="color:var(--accent);font-size:.9rem;"></i></span>`;
            return `<div style="display:flex;align-items:center;">${thumb}<span style="font-weight:600;">${safeName}</span></div>`;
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
        { data: 'actions',       name: 'actions', orderable: false, searchable: false, width: '132px',
          render: id => {
            const view = `<a href="/templates/${id}" class="btn btn-sm btn-muted" style="padding:.25rem .45rem;" title="View"><i class="bi bi-eye" style="font-size:.8rem;"></i></a>`;
            const edit = `<a href="/templates/${id}/edit" class="btn btn-sm btn-muted" style="padding:.25rem .45rem;" title="Edit"><i class="bi bi-pencil" style="font-size:.8rem;"></i></a>`;
            const exp  = `<a href="/templates/${id}/export" class="btn btn-sm btn-muted" style="padding:.25rem .45rem;" title="Export JSON"><i class="bi bi-download" style="font-size:.8rem;"></i></a>`;
            const del  = `<button onclick="deleteTemplate('${id}')" class="btn btn-sm btn-danger-soft" style="padding:.25rem .45rem;" title="Delete"><i class="bi bi-trash" style="font-size:.8rem;"></i></button>`;
            return `<div class="d-flex gap-1">${view}${edit}${exp}${del}</div>`;
          }},
    ],
    order: [[1, 'desc']],
    pageLength: 10,
    language: { search: '', searchPlaceholder: 'Search templates…', zeroRecords: 'No templates found.' },
});

// Selection checkboxes
$('#templatesTable').on('change', '.tpl-select', function () {
    const id = Number(this.value);
    if (this.checked) selectedIds.add(id);
    else selectedIds.delete(id);
    updateSelectedUi();
});

document.getElementById('selectAllTemplates')?.addEventListener('change', function () {
    const checked = this.checked;
    document.querySelectorAll('#templatesTable .tpl-select').forEach(cb => {
        cb.checked = checked;
        const id = Number(cb.value);
        if (checked) selectedIds.add(id);
        else selectedIds.delete(id);
    });
    updateSelectedUi();
});

function exportSelected() {
    if (selectedIds.size === 0) return;
    const params = new URLSearchParams();
    selectedIds.forEach(id => params.append('ids[]', String(id)));
    window.location.href = `{{ route('templates.export') }}?${params.toString()}`;
}

// Filter button click handler
document.querySelectorAll('.cat-filter').forEach(btn => {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.cat-filter').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        activeCat = this.dataset.cat;
        table.draw();
    });
});

// Import form handler
const importForm = document.getElementById('importTemplatesForm');
if (importForm) {
    importForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const feedback = document.getElementById('importFeedback');
        const submitBtn = document.getElementById('importSubmitBtn');
        const fileTabActive = document.getElementById('import-file-tab')?.classList.contains('active');

        const formData = new FormData(importForm);
        if (fileTabActive) {
            formData.delete('payload');
        } else {
            formData.delete('file');
        }

        feedback.className = 'd-none';
        feedback.innerHTML = '';
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Importing…';

        try {
            const res = await fetch('{{ route('templates.import') }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });
            const data = await res.json().catch(() => ({ message: 'Unexpected server response.' }));

            const errorList = Array.isArray(data.errors)
                ? data.errors
                : (data.errors ? Object.values(data.errors).flat() : []);

            const cls = res.ok ? 'alert alert-success py-2 px-3 mb-0 small' : 'alert alert-danger py-2 px-3 mb-0 small';
            let html = `<div class="fw-semibold">${escapeHtml(data.message || (res.ok ? 'Import completed.' : 'Import failed.'))}</div>`;
            if (errorList.length > 0) {
                html += '<ul class="mb-0 mt-1 ps-3">' + errorList.map(err => `<li>${escapeHtml(err)}</li>`).join('') + '</ul>';
            }
            feedback.className = cls;
            feedback.innerHTML = html;

            if (res.ok) {
                table.ajax.reload(null, false);
                document.getElementById('importFileInput').value = '';
                document.getElementById('importPayloadInput').value = '';
            }
        } catch {
            feedback.className = 'alert alert-danger py-2 px-3 mb-0 small';
            feedback.textContent = 'Network error while importing templates.';
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="bi bi-upload me-1"></i> Import Templates';
        }
    });
}

function deleteTemplate(id) {
    if (!confirm('Delete this template? This cannot be undone.')) return;
    fetch(`/templates/${id}`, {
        method: 'DELETE',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
    }).then(r => r.json().then(j => {
        if (r.ok) {
            selectedIds.delete(Number(id));
            updateSelectedUi();
            table.ajax.reload();
        } else alert(j.message);
    }));
}
</script>
@endpush
