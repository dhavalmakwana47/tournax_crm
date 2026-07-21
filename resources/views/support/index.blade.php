@extends('layouts.app')
@section('title', 'Support Tickets')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Support Tickets</span>
@endsection

@section('content')
<style>
.modal-content-tx {
    background-color: var(--surface) !important;
    border: 1px solid var(--border) !important;
    border-radius: var(--radius) !important;
    color: var(--text-primary) !important;
}
.modal-header-tx {
    border-bottom: 1px solid var(--border) !important;
}
.modal-footer-tx {
    border-top: 1px solid var(--border) !important;
}
.message-box-tx {
    background-color: var(--bg);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    color: var(--text-primary);
}
</style>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Support Tickets</h1>
        <p class="page-subtitle">Review and manage support ticket queries submitted by visitors</p>
    </div>
</div>

<div class="card-dark p-3 mb-3">
    <div class="d-flex flex-wrap gap-2 align-items-end">
        <div>
            <label class="form-label mb-1" style="font-size:.75rem;">Status</label>
            <select id="filterStatus" class="form-control" style="min-width:150px;">
                <option value="">All Tickets</option>
                <option value="pending">Pending</option>
                <option value="resolved">Resolved</option>
                <option value="ignored">Ignored</option>
            </select>
        </div>
        <button id="btnClearFilters" class="btn btn-muted btn-sm" style="height:38px;">Clear</button>
    </div>
</div>

<div class="card-dark p-3">
    <div class="table-responsive-tx">
        <table id="supportTable" class="table table-dark w-100">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Subject</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Support Ticket Viewer Modal -->
<div class="modal fade" id="ticketModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-tx">
            <div class="modal-header modal-header-tx">
                <h5 class="modal-title font-bold" id="modalSubject">Subject</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2 text-xs text-secondary-tx">
                    <strong>From:</strong> <span id="modalName">Name</span> &lt;<span id="modalEmail">email</span>&gt;
                </div>
                <div class="mb-3 text-xs text-secondary-tx">
                    <strong>Date:</strong> <span id="modalDate">Date</span>
                </div>
                <hr class="border-secondary opacity-10 my-2">
                <div class="message-box-tx p-3 text-sm whitespace-pre-wrap leading-relaxed" id="modalMessage">
                    Message text...
                </div>
            </div>
            <div class="modal-footer modal-footer-tx">
                <button type="button" class="btn btn-muted btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const table = $('#supportTable').DataTable({
    scrollX: true,
    processing: true,
    serverSide: true,
    ajax: {
        url: '{{ url('/support/datatable') }}',
        data: d => {
            d.status = $('#filterStatus').val();
        },
    },
    columns: [
        { data: 'id',      name: 'id',      width: '50px' },
        { data: 'name',    name: 'name',    render: v => `<span style="font-weight:600;">${v}</span>` },
        { data: 'email',   name: 'email',   render: v => `<span style="color:var(--text-secondary);">${v}</span>` },
        { data: 'subject', name: 'subject', render: v => `<span>${v}</span>` },
        { data: 'status',  name: 'status',  width: '100px',
          render: status => {
              if (status === 'resolved') {
                  return '<span class="badge badge-success">Resolved</span>';
              }
              if (status === 'ignored') {
                  return '<span class="badge badge-muted">Ignored</span>';
              }
              return '<span class="badge badge-accent">Pending</span>';
          }
        },
        { data: 'created_at', name: 'created_at', width: '130px',
          render: val => val ? new Date(val).toLocaleDateString('en-GB', {day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'}) : '—' },
        { data: 'actions',    name: 'actions',    orderable: false, searchable: false, width: '150px',
          render: (id, type, row) => {
              let buttons = `
                <button class="btn btn-sm btn-muted me-1" style="padding:.25rem .45rem;" title="View Message" onclick="viewTicket('${row.name}', '${row.email}', '${row.subject}', \`${row.message.replace(/`/g, '\\`').replace(/\$/g, '\\$')}\`, '${row.created_at}')">
                    <i class="bi bi-eye" style="font-size:.8rem;"></i>
                </button>
              `;

              @can('support.edit')
              if (row.status === 'pending') {
                  buttons += `
                    <form method="POST" action="/support/${id}/status" class="d-inline me-1">
                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                        <input type="hidden" name="_method" value="PUT">
                        <input type="hidden" name="status" value="resolved">
                        <button type="submit" class="btn btn-sm btn-accent-soft" style="padding:.25rem .45rem;" title="Resolve">
                            <i class="bi bi-check-lg" style="font-size:.8rem;"></i>
                        </button>
                    </form>
                    <form method="POST" action="/support/${id}/status" class="d-inline me-1">
                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                        <input type="hidden" name="_method" value="PUT">
                        <input type="hidden" name="status" value="ignored">
                        <button type="submit" class="btn btn-sm btn-muted" style="padding:.25rem .45rem;" title="Ignore">
                            <i class="bi bi-eye-slash" style="font-size:.8rem;"></i>
                        </button>
                    </form>
                  `;
              }

              buttons += `
                <form method="POST" action="/support/${id}" onsubmit="return confirm('Delete this ticket?')" class="d-inline">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit" class="btn btn-sm btn-danger-soft" style="padding:.25rem .45rem;" title="Delete">
                        <i class="bi bi-trash" style="font-size:.8rem;"></i>
                    </button>
                </form>
              `;
              @endcan

              return buttons;
          }
        },
    ],
    order: [[0, 'desc']],
    pageLength: 10,
    language: { search: '', searchPlaceholder: 'Search tickets…', zeroRecords: 'No tickets found.' },
});

$('#filterStatus').on('change', () => table.ajax.reload());
$('#btnClearFilters').on('click', () => {
    $('#filterStatus').val('');
    table.ajax.reload();
});

function viewTicket(name, email, subject, message, dateStr) {
    $('#modalSubject').text(subject);
    $('#modalName').text(name);
    $('#modalEmail').text(email);
    $('#modalMessage').text(message);
    
    const formattedDate = dateStr ? new Date(dateStr).toLocaleDateString('en-GB', {day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'}) : '—';
    $('#modalDate').text(formattedDate);

    const modal = new bootstrap.Modal(document.getElementById('ticketModal'));
    modal.show();
}
</script>
@endpush
