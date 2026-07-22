@extends('layouts.app')

@section('title', 'Widget CMS – Design Management')

@section('breadcrumb')
<a href="{{ url('/dashboard') }}">Home</a>
<span class="divider">/</span>
<span>Widgets</span>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 fw-bold text-white"><i class="bi bi-palette text-primary me-2"></i>Widget Templates CMS</h4>
        <p class="text-secondary small mb-0">Manage Flutter mobile & server-driven graphic templates, assets, and design configurations</p>
    </div>
    @can('widgets.create')
    <a href="{{ route('admin.widgets.create') }}" class="btn btn-primary btn-sm rounded-pill px-3">
        <i class="bi bi-plus-lg me-1"></i> Create New Widget
    </a>
    @endcan
</div>

{{-- Filters Card --}}
<div class="card bg-dark border-secondary border-opacity-25 mb-4 shadow-sm">
    <div class="card-body p-3">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label text-secondary small fw-semibold">Widget Type</label>
                <select id="filterType" class="form-select form-select-sm bg-black text-white border-secondary">
                    <option value="">All Widget Types</option>
                    @foreach($types as $type)
                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label text-secondary small fw-semibold">Category</label>
                <select id="filterCategory" class="form-select form-select-sm bg-black text-white border-secondary">
                    <option value="">All Categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label text-secondary small fw-semibold">Status</label>
                <select id="filterStatus" class="form-select form-select-sm bg-black text-white border-secondary">
                    <option value="">All Statuses</option>
                    <option value="published">Published</option>
                    <option value="draft">Draft</option>
                    <option value="archived">Archived</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label text-secondary small fw-semibold">Access Tier</label>
                <select id="filterPremium" class="form-select form-select-sm bg-black text-white border-secondary">
                    <option value="">All Tiers</option>
                    <option value="1">PRO / Premium</option>
                    <option value="0">Free</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="button" id="btnResetFilters" class="btn btn-outline-secondary btn-sm w-100">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Filters
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Bulk Action Bar & Table --}}
<div class="card bg-dark border-secondary border-opacity-25 shadow-sm">
    <div class="card-header bg-dark border-secondary border-opacity-25 d-flex justify-content-between align-items-center py-3">
        <div class="d-flex align-items-center gap-2">
            <select id="bulkActionSelect" class="form-select form-select-sm bg-black text-white border-secondary w-auto">
                <option value="">Bulk Actions</option>
                <option value="publish">Publish Selected</option>
                <option value="archive">Archive Selected</option>
                <option value="delete">Delete Selected</option>
            </select>
            <button type="button" id="btnApplyBulk" class="btn btn-outline-primary btn-sm">Apply</button>
        </div>
        <span class="text-secondary small" id="selectedCount">0 items selected</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table id="widgetsTable" class="table table-dark table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th width="40"><input type="checkbox" id="selectAll" class="form-check-input"></th>
                        <th>Widget Name & Slug</th>
                        <th>Type</th>
                        <th>Category</th>
                        <th>Version</th>
                        <th>Status</th>
                        <th>Access</th>
                        <th>Assets</th>
                        <th>Updated</th>
                        <th width="140" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    const table = $('#widgetsTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('admin.widgets.datatable') }}",
            data: function(d) {
                d.type_id = $('#filterType').val();
                d.category_id = $('#filterCategory').val();
                d.status = $('#filterStatus').val();
                d.is_premium = $('#filterPremium').val();
            }
        },
        columns: [
            { data: 'checkbox', orderable: false, searchable: false },
            { 
                data: 'name', 
                render: function(data, type, row) {
                    return `
                        <div class="d-flex align-items-center">
                            <div class="avatar bg-black rounded p-1 me-2 border border-secondary" style="width:36px; height:36px; display:flex; align-items:center; justify-content:center;">
                                <i class="bi bi-layers text-primary"></i>
                            </div>
                            <div>
                                <a href="/admin/widgets/${row.id}" class="text-white fw-bold text-decoration-none">${data}</a>
                                <div class="text-secondary micro-text">${row.slug}</div>
                            </div>
                        </div>
                    `;
                }
            },
            { data: 'type_name' },
            { data: 'category_name' },
            { data: 'version', render: v => `<span class="badge bg-secondary font-monospace">${v}</span>` },
            { 
                data: 'status',
                render: function(status) {
                    const badgeClass = status === 'published' ? 'bg-success' : (status === 'draft' ? 'bg-warning text-dark' : 'bg-danger');
                    return `<span class="badge ${badgeClass}">${status.toUpperCase()}</span>`;
                }
            },
            { 
                data: 'is_premium',
                render: isPrem => isPrem 
                    ? '<span class="badge bg-warning text-dark"><i class="bi bi-star-fill me-1"></i>PRO</span>' 
                    : '<span class="badge bg-dark border border-secondary text-secondary">FREE</span>'
            },
            { data: 'assets_count', render: c => `<span class="badge bg-dark border border-secondary">${c} files</span>` },
            { data: 'last_updated' },
            { 
                data: 'id',
                orderable: false,
                searchable: false,
                className: 'text-end',
                render: function(id, type, row) {
                    return `
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                Actions
                            </button>
                            <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow">
                                <li><a class="dropdown-menu-item dropdown-item" href="/admin/widgets/${id}"><i class="bi bi-eye me-2"></i>View Inspector</a></li>
                                <li><a class="dropdown-menu-item dropdown-item" href="/admin/widgets/${id}/edit"><i class="bi bi-pencil me-2"></i>Edit Configuration</a></li>
                                <li><a class="dropdown-menu-item dropdown-item btn-duplicate" href="#" data-id="${id}"><i class="bi bi-copy me-2"></i>Duplicate Template</a></li>
                                <li><a class="dropdown-menu-item dropdown-item btn-publish" href="#" data-id="${id}"><i class="bi bi-arrow-repeat me-2"></i>Toggle Status</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-menu-item dropdown-item text-danger btn-delete" href="#" data-id="${id}"><i class="bi bi-trash me-2"></i>Delete</a></li>
                            </ul>
                        </div>
                    `;
                }
            }
        ]
    });

    // Filter Change Event
    $('#filterType, #filterCategory, #filterStatus, #filterPremium').on('change', function() {
        table.ajax.reload();
    });

    $('#btnResetFilters').on('click', function() {
        $('#filterType, #filterCategory, #filterStatus, #filterPremium').val('');
        table.ajax.reload();
    });

    // Checkbox selection handling
    $('#selectAll').on('change', function() {
        $('.widget-select-item').prop('checked', this.checked);
        updateSelectedCount();
    });

    $(document).on('change', '.widget-select-item', function() {
        updateSelectedCount();
    });

    function updateSelectedCount() {
        const count = $('.widget-select-item:checked').length;
        $('#selectedCount').text(`${count} items selected`);
    }

    // Duplicate Template
    $(document).on('click', '.btn-duplicate', function(e) {
        e.preventDefault();
        const id = $(this).data('id');
        const form = $('<form>', { method: 'POST', action: `/admin/widgets/${id}/duplicate` });
        form.append($('<input>', { type: 'hidden', name: '_token', value: window.csrfToken }));
        $('body').append(form);
        form.submit();
    });

    // Toggle Publish
    $(document).on('click', '.btn-publish', function(e) {
        e.preventDefault();
        const id = $(this).data('id');
        $.post(`/admin/widgets/${id}/publish`, { _token: window.csrfToken }, function(res) {
            table.ajax.reload(null, false);
        });
    });

    // Delete single item
    $(document).on('click', '.btn-delete', function(e) {
        e.preventDefault();
        if (!confirm('Are you sure you want to delete this widget template?')) return;
        const id = $(this).data('id');
        $.ajax({
            url: `/admin/widgets/${id}`,
            type: 'DELETE',
            data: { _token: window.csrfToken },
            success: function() { table.ajax.reload(); }
        });
    });

    // Bulk actions
    $('#btnApplyBulk').on('click', function() {
        const action = $('#bulkActionSelect').val();
        const ids = $('.widget-select-item:checked').map((_, el) => $(el).val()).get();

        if (!action || ids.length === 0) {
            alert('Please select an action and at least one item.');
            return;
        }

        if (action === 'delete' && !confirm('Are you sure you want to delete selected items?')) return;

        $.post("{{ route('admin.widgets.bulk-action') }}", {
            _token: window.csrfToken,
            action: action,
            ids: ids
        }, function(res) {
            table.ajax.reload();
            $('#selectAll').prop('checked', false);
            updateSelectedCount();
        });
    });
});
</script>
@endpush
