@extends('layouts.app')
@section('title', 'Users')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Users</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Users</h1>
        <p class="page-subtitle">Manage all registered user accounts</p>
    </div>
    <div class="page-actions">
        <a href="{{ url('/users/roles') }}" class="btn btn-muted btn-sm">
            <i class="bi bi-person-badge me-1"></i> Manage Roles
        </a>
        <a href="{{ url('/users/create') }}" class="btn btn-accent btn-sm">
            <i class="bi bi-person-plus me-1"></i> Add User
        </a>
    </div>
</div>

<div id="usersAlert" class="d-none mb-3" role="alert"></div>

<div class="card-dark p-3 mb-3">
    <div class="d-flex flex-wrap gap-2 align-items-end">
        <div>
            <label class="form-label mb-1" style="font-size:.75rem;">Role</label>
            <select id="filterRole" class="form-control" style="min-width:150px;">
                <option value="">All Roles</option>
                @foreach($roles as $role)
                    <option value="{{ $role->name }}">{{ ucfirst($role->name) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label mb-1" style="font-size:.75rem;">Email Verified</label>
            <select id="filterVerified" class="form-control" style="min-width:150px;">
                <option value="">All</option>
                <option value="1">Verified</option>
                <option value="0">Unverified</option>
            </select>
        </div>
        <button id="btnClearFilters" class="btn btn-muted btn-sm" style="height:38px;">Clear</button>
    </div>
</div>

<div class="card-dark p-3">
    <div class="table-responsive-tx">
    <table id="usersTable" class="table table-dark w-100">
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Roles</th>
                <th>Google</th>
                <th>Mobile Activity</th>
                <th>Web Activity</th>
                <th>Joined</th>
                <th>Actions</th>
            </tr>
        </thead>
    </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
const escapeHtml = val => String(val ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');

let usersAlertTimer = null;
function showUsersAlert(type, message) {
    const box = document.getElementById('usersAlert');
    const icon = type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill';
    const cls = type === 'success' ? 'tx-alert tx-alert-success' : 'tx-alert tx-alert-danger';
    box.className = `${cls} mb-3`;
    box.style.opacity = '1';
    box.innerHTML = `<i class="bi ${icon}"></i> <span>${escapeHtml(message)}</span>`;
    clearTimeout(usersAlertTimer);
    usersAlertTimer = setTimeout(() => {
        box.className = 'd-none mb-3';
    }, 4000);
}

const formatDateTime = val => val
    ? new Date(val).toLocaleString('en-GB', {day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit',second:'2-digit'})
    : '<span style="color:var(--text-muted);">—</span>';

const table = $('#usersTable').DataTable({
    scrollX: true,
    processing: true,
    serverSide: true,
    ajax: {
        url: '{{ url('/users/datatable') }}',
        data: d => {
            d.role     = $('#filterRole').val();
            d.verified = $('#filterVerified').val();
        },
    },
    columns: [
        { data: 'id',         name: 'id',         width: '50px' },
        { data: 'name',       name: 'name',       render: v => `<span style="font-weight:600;">${v}</span>` },
        { data: 'email',      name: 'email',      render: v => `<span style="color:var(--text-secondary);">${v}</span>` },
        { data: 'roles',      name: 'roles',      orderable: false, searchable: false,
          render: val => val
            ? val.split(',').map(r => `<span class="badge badge-accent me-1">${r.trim()}</span>`).join('')
            : '<span style="color:var(--text-muted);font-size:.75rem;">No role</span>' },
        { data: 'google', name: 'google', orderable: false, searchable: false,
          render: val => val === 'Yes'
            ? '<span class="badge badge-success">Yes</span>'
            : '<span style="color:var(--text-muted);font-size:.75rem;">No</span>' },
        { data: 'last_activity_date', name: 'last_activity_date', orderable: true, searchable: false,
          render: formatDateTime },
        { data: 'web_last_activity_date', name: 'web_last_activity_date', orderable: true, searchable: false,
          render: formatDateTime },
        { data: 'created_at', name: 'created_at',
          render: formatDateTime },
        { data: 'actions',    name: 'actions',    orderable: false, searchable: false, width: '60px',
          render: (id, type, row) => {
            if (!row.can_delete) {
              return `<span class="badge badge-muted" title="Super Admin cannot be deleted" style="font-size:.7rem;">
                <i class="bi bi-shield-lock"></i>
              </span>`;
            }
            return `
              <button type="button" data-id="${Number(id)}" data-name="${escapeHtml(row.name)}" class="btn btn-sm btn-danger-soft js-delete-user" style="padding:.25rem .45rem;" title="Delete">
                  <i class="bi bi-trash" style="font-size:.8rem;"></i>
              </button>`;
          } },
    ],
    order: [[0, 'desc']],
    pageLength: 10,
    language: { search: '', searchPlaceholder: 'Search users…', zeroRecords: 'No users found.' },
});

$('#filterRole, #filterVerified').on('change', () => table.ajax.reload());
$('#btnClearFilters').on('click', () => {
    $('#filterRole, #filterVerified').val('');
    table.ajax.reload();
});

$('#usersTable').on('click', '.js-delete-user', function () {
    const btn = this;
    const id = Number($(btn).data('id'));
    const name = String($(btn).attr('data-name') || 'this user');

    if (!confirm(`Delete user "${name}"?`)) {
        return;
    }

    btn.disabled = true;

    fetch(`/users/${id}`, {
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
                showUsersAlert('danger', data.message || 'Failed to delete user.');
                return;
            }
            showUsersAlert('success', data.message || 'User deleted.');
            table.ajax.reload(() => {
                const info = table.page.info();
                if (info.page > 0 && table.rows().count() === 0) {
                    table.page('previous').draw('page');
                }
            }, false);
        })
        .catch(() => {
            showUsersAlert('danger', 'Network error while deleting user.');
        })
        .finally(() => {
            btn.disabled = false;
        });
});
</script>
@endpush
