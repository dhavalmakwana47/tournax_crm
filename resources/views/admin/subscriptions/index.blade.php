@extends('layouts.app')
@section('title', 'Purchased Subscriptions')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Purchased Subscriptions</span>
@endsection

@push('styles')
<style>
    .organizer-cell,
    .payment-cell {
        min-width: 185px;
        max-width: 260px;
        white-space: normal;
        word-break: break-word;
    }
    #adminSubscriptionsTable th,
    #adminSubscriptionsTable td.tx-nowrap {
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
    .tx-modal-dark {
        background: var(--surface);
        border: 1px solid var(--border);
        color: var(--text-primary);
    }
    .tx-modal-dark .modal-header,
    .tx-modal-dark .modal-footer {
        border-color: var(--border);
    }
    .assign-mode-btn {
        background: var(--bg);
        border: 1px solid var(--border);
        color: var(--text-secondary);
        border-radius: 8px;
        padding: .45rem .85rem;
        font-size: .8rem;
        font-weight: 600;
        flex: 1;
        transition: all .15s ease;
    }
    .assign-mode-btn.active {
        border-color: var(--accent);
        background: var(--accent-soft);
        color: var(--text-primary);
    }
    .assign-feature-row {
        display: grid;
        grid-template-columns: 1fr 1.1fr;
        gap: .5rem;
        align-items: center;
        padding: .45rem .6rem;
        border: 1px solid var(--border);
        border-radius: 8px;
        background: var(--bg);
    }
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Purchased Subscriptions</h1>
        <p class="page-subtitle">Monitor organizer plan purchases, Razorpay payment records, billing periods, and assign custom plans</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <span class="badge badge-muted px-3 py-2" style="font-size:.78rem;">
            Paid Active: <strong class="ms-1 text-white" id="summary-paid-active">{{ $paidSummary['paid_active'] ?? 0 }}</strong>
        </span>
        <span class="badge badge-muted px-3 py-2" style="font-size:.78rem;">
            Razorpay Orders: <strong class="ms-1 text-white" id="summary-razorpay-total">{{ $paidSummary['razorpay_total'] ?? 0 }}</strong>
        </span>
        @if(auth()->user()?->can(\App\Enums\PermissionEnum::SubscriptionsEdit->value) || auth()->user()?->can(\App\Enums\PermissionEnum::SubscriptionsCreate->value))
            <button type="button" class="btn btn-accent btn-sm" data-bs-toggle="modal" data-bs-target="#assignSubscriptionModal">
                <i class="bi bi-plus-lg me-1"></i> Assign Plan / Custom
            </button>
        @endif
    </div>
</div>

<div id="adminSubscriptionAlert" class="d-none mb-3"></div>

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
            <select id="filterStatus" class="form-control" style="min-width:150px;">
                <option value="">All Statuses</option>
                @foreach($statuses as $statusEnum)
                    <option value="{{ $statusEnum->value }}">{{ ucfirst($statusEnum->value) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filterPlan" class="form-label mb-1" style="font-size:.75rem;">Plan</label>
            <select id="filterPlan" class="form-control" style="min-width:165px;">
                <option value="">All Plans</option>
                @foreach($plans as $plan)
                    <option value="{{ $plan->id }}">{{ $plan->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filterProvider" class="form-label mb-1" style="font-size:.75rem;">Provider</label>
            <select id="filterProvider" class="form-control" style="min-width:145px;">
                <option value="">All Providers</option>
                @foreach($paymentProviders as $providerEnum)
                    <option value="{{ $providerEnum->value }}">{{ ucfirst($providerEnum->value) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filterPaymentType" class="form-label mb-1" style="font-size:.75rem;">Payment Type</label>
            <select id="filterPaymentType" class="form-control" style="min-width:155px;">
                <option value="">All Types</option>
                @foreach($paymentTypes as $typeEnum)
                    <option value="{{ $typeEnum->value }}">{{ ucwords(str_replace('_', ' ', $typeEnum->value)) }}</option>
                @endforeach
            </select>
        </div>
        <button type="button" id="btnClearFilters" class="btn btn-muted btn-sm" style="height:38px;">Clear</button>
    </div>
</div>

{{-- DataTable --}}
<div class="card-dark p-2 p-sm-3">
    <div class="table-responsive-tx">
        <table id="adminSubscriptionsTable" class="table table-dark w-100">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Organizer</th>
                    <th>Plan</th>
                    <th>Payment &amp; Reference IDs</th>
                    <th>Billing Period</th>
                    <th>Status</th>
                    <th>Created</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

{{-- Assign Existing or Custom Subscription Modal --}}
@if(auth()->user()?->can(\App\Enums\PermissionEnum::SubscriptionsEdit->value) || auth()->user()?->can(\App\Enums\PermissionEnum::SubscriptionsCreate->value))
<div class="modal fade" id="assignSubscriptionModal" tabindex="-1" aria-labelledby="assignSubscriptionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content tx-modal-dark">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold" id="assignSubscriptionModalLabel" style="font-size:1rem;">Assign Plan or Custom Subscription</h5>
                    <div style="font-size:.75rem;color:var(--text-muted);">Grant an existing tier or configure a custom one-off plan for any user.</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="assignSubscriptionForm">
                <div class="modal-body space-y-3" style="display:flex;flex-direction:column;gap:1rem;">
                    <div id="assignModalError" class="tx-alert tx-alert-danger d-none"></div>

                    {{-- User Picker --}}
                    <div>
                        <label class="form-label mb-1" style="font-size:.78rem;font-weight:600;">Select User / Organizer <span class="text-danger">*</span></label>
                        <input type="text" id="assignUserSearch" class="form-control mb-2" placeholder="Search user by name, email, or organization…" style="font-size:.82rem;">
                        <select id="assignUserId" name="user_id" class="form-control" required style="font-size:.82rem;">
                            <option value="">-- Choose User --</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}">
                                    {{ $u->name }} ({{ $u->email }})@if($u->organization) — {{ $u->organization->name }}@endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Mode Switch --}}
                    <div>
                        <label class="form-label mb-1" style="font-size:.78rem;font-weight:600;">Plan Type</label>
                        <div class="d-flex gap-2">
                            <button type="button" class="assign-mode-btn active" data-assign-mode="existing">
                                <i class="bi bi-layers me-1"></i> Existing Plan
                            </button>
                            <button type="button" class="assign-mode-btn" data-assign-mode="custom">
                                <i class="bi bi-sliders me-1"></i> Create Custom Plan
                            </button>
                        </div>
                        <input type="hidden" id="assignModeInput" name="mode" value="existing">
                    </div>

                    {{-- Mode A: Existing Plan --}}
                    <div id="modeExistingSection">
                        <label for="assignPlanId" class="form-label mb-1" style="font-size:.78rem;font-weight:600;">Choose Plan <span class="text-danger">*</span></label>
                        <select id="assignPlanId" name="plan_id" class="form-control" style="font-size:.82rem;">
                            @foreach($assignablePlans as $plan)
                                <option value="{{ $plan->id }}">
                                    {{ $plan->name }} ({{ (float)$plan->price > 0 ? $plan->currency . ' ' . number_format((float)$plan->price, 2) : 'Free' }} · {{ $plan->billing_cycle }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Mode B: Custom Plan Builder --}}
                    <div id="modeCustomSection" class="d-none flex-column gap-3" style="border:1px solid var(--border);border-radius:10px;padding:.9rem;background:rgba(255,255,255,.02);">
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <label for="customPlanName" class="form-label mb-1" style="font-size:.75rem;">Custom Plan Name <span class="text-danger">*</span></label>
                                <input type="text" id="customPlanName" class="form-control" placeholder="e.g. Partner Pro Deal" maxlength="100">
                            </div>
                            <div class="col-6 col-sm-3">
                                <label for="customPrice" class="form-label mb-1" style="font-size:.75rem;">Amount</label>
                                <input type="number" id="customPrice" class="form-control" value="0" min="0" step="0.01">
                            </div>
                            <div class="col-6 col-sm-3">
                                <label for="customCurrency" class="form-label mb-1" style="font-size:.75rem;">Currency</label>
                                <input type="text" id="customCurrency" class="form-control text-uppercase" value="INR" maxlength="3">
                            </div>
                        </div>

                        <div class="row g-2">
                            <div class="col-sm-6">
                                <label for="customMaxTournaments" class="form-label mb-1" style="font-size:.75rem;">Max Active Tournaments <span style="color:var(--text-muted);">(blank = Unlimited)</span></label>
                                <input type="number" id="customMaxTournaments" class="form-control" min="1" placeholder="Unlimited">
                            </div>
                            <div class="col-sm-6">
                                <label for="customMaxTeams" class="form-label mb-1" style="font-size:.75rem;">Max Teams / Tournament <span style="color:var(--text-muted);">(blank = Unlimited)</span></label>
                                <input type="number" id="customMaxTeams" class="form-control" min="2" placeholder="Unlimited">
                            </div>
                        </div>

                        <div>
                            <label for="customDescription" class="form-label mb-1" style="font-size:.75rem;">Custom Plan Note / Description</label>
                            <input type="text" id="customDescription" class="form-control" maxlength="500" placeholder="Custom enterprise or sponsor package details…">
                        </div>

                        @if($features->isNotEmpty())
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span style="font-size:.75rem;font-weight:600;color:var(--text-secondary);">Plan Features &amp; Overrides</span>
                                <button type="button" id="customSelectAllFeatures" class="btn btn-sm btn-accent-soft" style="font-size:.72rem;">Select All</button>
                            </div>
                            <div class="d-flex flex-column gap-2" style="max-height:210px;overflow-y:auto;padding-right:2px;">
                                @foreach($features as $feature)
                                    <div class="assign-feature-row">
                                        <label class="d-flex align-items-center gap-2 m-0" style="cursor:pointer;">
                                            <input type="checkbox" class="custom-feature-check" data-id="{{ $feature->id }}" style="accent-color:var(--accent);">
                                            <span style="font-size:.78rem;font-weight:600;color:var(--text-primary);">{{ $feature->name }}</span>
                                        </label>
                                        <input type="text" class="form-control custom-feature-value" placeholder="Yes / 10 / Unlimited" style="font-size:.76rem;padding:.3rem .5rem;" disabled>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>

                    {{-- Billing Period & Status --}}
                    <div class="row g-2 align-items-end">
                        <div class="col-12">
                            <div class="d-flex flex-wrap align-items-center gap-1.5">
                                <span style="font-size:.72rem;color:var(--text-muted);margin-right:.25rem;">Quick Duration:</span>
                                <button type="button" class="btn btn-sm btn-muted js-duration-preset" data-days="30" style="font-size:.72rem;padding:.2rem .5rem;">30 Days</button>
                                <button type="button" class="btn btn-sm btn-muted js-duration-preset" data-days="90" style="font-size:.72rem;padding:.2rem .5rem;">90 Days</button>
                                <button type="button" class="btn btn-sm btn-muted js-duration-preset" data-days="365" style="font-size:.72rem;padding:.2rem .5rem;">1 Year</button>
                                <button type="button" class="btn btn-sm btn-muted js-duration-preset" data-days="lifetime" style="font-size:.72rem;padding:.2rem .5rem;">Lifetime / No Expiry</button>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <label for="assignStartDate" class="form-label mb-1" style="font-size:.75rem;">Start Date <span class="text-danger">*</span></label>
                            <input type="date" id="assignStartDate" class="form-control" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-sm-4">
                            <label for="assignEndDate" class="form-label mb-1" style="font-size:.75rem;">End Date <span style="color:var(--text-muted);">(blank = Lifetime)</span></label>
                            <input type="date" id="assignEndDate" class="form-control" value="{{ now()->addDays(30)->toDateString() }}">
                        </div>
                        <div class="col-sm-4">
                            <label for="assignStatus" class="form-label mb-1" style="font-size:.75rem;">Status</label>
                            <select id="assignStatus" class="form-control" required>
                                @foreach($statuses as $statusEnum)
                                    <option value="{{ $statusEnum->value }}" @selected($statusEnum->value === 'active')>{{ ucfirst($statusEnum->value) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="assignReferenceNote" class="form-label mb-1" style="font-size:.75rem;">Payment / Admin Reference Note <span style="color:var(--text-muted);">(optional)</span></label>
                        <input type="text" id="assignReferenceNote" class="form-control" maxlength="255" placeholder="e.g. Offline UPI / Partner Comp / Event Sponsor">
                    </div>

                    <label class="d-flex align-items-center gap-2 m-0" style="cursor:pointer;font-size:.8rem;color:var(--text-secondary);">
                        <input type="checkbox" id="assignCancelPrevious" checked style="accent-color:var(--accent);">
                        <span>Cancel user's previous active subscriptions automatically</span>
                    </label>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-muted btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="btnSubmitAssign" class="btn btn-accent btn-sm">
                        <i class="bi bi-check2-circle me-1"></i> Assign Subscription
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
const canEditSubscription = @json(auth()->user()?->can(\App\Enums\PermissionEnum::SubscriptionsEdit->value) ?? false);
const availableStatuses = @json(array_map(static fn ($s) => $s->value, $statuses));

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function showAdminAlert(type, message) {
    const box = document.getElementById('adminSubscriptionAlert');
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

function updateCounts(counts, paidSummary) {
    if (counts) {
        Object.entries(counts).forEach(([key, value]) => {
            const el = document.getElementById(`count-${key}`);
            if (el) el.textContent = String(value ?? 0);
        });
    }
    if (paidSummary) {
        const paidEl = document.getElementById('summary-paid-active');
        const rzpEl = document.getElementById('summary-razorpay-total');
        if (paidEl) paidEl.textContent = String(paidSummary.paid_active ?? 0);
        if (rzpEl) rzpEl.textContent = String(paidSummary.razorpay_total ?? 0);
    }
}

function formatDate(val) {
    if (!val) return '—';
    const date = new Date(val);
    if (Number.isNaN(date.getTime())) return '—';
    return date.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}

function renderStatusBadge(status) {
    if (status === 'active') {
        return '<span class="badge badge-success"><i class="bi bi-check-circle me-1"></i>Active</span>';
    }
    if (status === 'pending') {
        return '<span class="badge" style="background:rgba(245,158,11,.15);color:#fbbf24;"><i class="bi bi-hourglass-split me-1"></i>Pending</span>';
    }
    if (status === 'expired') {
        return '<span class="badge" style="background:rgba(148,163,184,.15);color:#cbd5e1;">Expired</span>';
    }
    return '<span class="badge" style="background:rgba(239,68,68,.15);color:#f87171;">Cancelled</span>';
}

const subscriptionsTable = $('#adminSubscriptionsTable').DataTable({
    scrollX: true,
    autoWidth: false,
    processing: true,
    serverSide: true,
    ajax: {
        url: '{{ route('admin.subscriptions.datatable') }}',
        data: d => {
            d.status           = $('#filterStatus').val();
            d.plan_id          = $('#filterPlan').val();
            d.payment_provider = $('#filterProvider').val();
            d.payment_type     = $('#filterPaymentType').val();
        },
    },
    columns: [
        { data: 'id', name: 'user_subscriptions.id', width: '48px' },
        {
            data: 'user_name',
            name: 'user_name',
            orderable: false,
            className: 'organizer-cell',
            render: (name, type, row) => {
                const org = row.organization_name
                    ? `<div style="font-weight:600;color:var(--text-primary);">${escapeHtml(row.organization_name)}</div>`
                    : '';
                const owner = `<div style="font-size:.78rem;color:var(--text-secondary);font-weight:600;">${escapeHtml(name)}</div>`;
                const email = row.user_email
                    ? `<div style="font-size:.71rem;color:var(--text-muted);">${escapeHtml(row.user_email)}</div>`
                    : '';
                return `${org}${owner}${email}`;
            }
        },
        {
            data: 'plan_name',
            name: 'plan_name',
            orderable: false,
            className: 'tx-nowrap',
            render: (name, type, row) => {
                const isOneTime = row.payment_type_value === 'one_time' && row.plan_one_time_price !== null;
                const priceVal = isOneTime ? row.plan_one_time_price : row.plan_price;
                const priceNum = Number(priceVal ?? 0);
                const priceText = priceNum > 0
                    ? `${escapeHtml(row.plan_currency)} ${priceNum.toFixed(2)}`
                    : 'Free';
                const cycle = row.plan_cycle ? ` · ${escapeHtml(row.plan_cycle)}` : '';
                const customBadge = row.plan_is_custom
                    ? '<span class="badge ms-1" style="background:rgba(168,85,247,.18);color:#d8b4fe;font-size:.65rem;">Custom</span>'
                    : '';
                return `
                    <div style="font-weight:600;color:var(--text-primary);">${escapeHtml(name)}${customBadge}</div>
                    <div style="font-size:.72rem;color:var(--text-muted);">${priceText}${cycle}</div>
                `;
            }
        },
        {
            data: 'provider_value',
            name: 'user_subscriptions.payment_provider',
            className: 'payment-cell',
            render: (provider, type, row) => {
                const providerBadge = provider === 'razorpay'
                    ? '<span class="badge" style="background:rgba(59,130,246,.15);color:#60a5fa;">Razorpay</span>'
                    : provider === 'manual'
                        ? '<span class="badge" style="background:rgba(168,85,247,.18);color:#d8b4fe;">Manual</span>'
                        : '<span class="badge badge-muted">Free</span>';
                const typeLabel = escapeHtml((row.payment_type_value || '').replace(/_/g, ' '));
                const ids = [];
                if (row.razorpay_order_id) ids.push(`Order: <code>${escapeHtml(row.razorpay_order_id)}</code>`);
                if (row.razorpay_subscription_id) ids.push(`Sub: <code>${escapeHtml(row.razorpay_subscription_id)}</code>`);
                if (row.razorpay_payment_id) ids.push(`Pay: <code>${escapeHtml(row.razorpay_payment_id)}</code>`);
                if (row.provider_subscription_id) ids.push(`Ref: <code>${escapeHtml(row.provider_subscription_id)}</code>`);
                return `
                    <div class="d-flex flex-wrap gap-1 align-items-center">
                        ${providerBadge}
                        <span class="badge badge-muted text-capitalize">${typeLabel}</span>
                    </div>
                    ${ids.length ? `<div style="font-size:.7rem;color:var(--text-muted);margin-top:4px;">${ids.join('<br>')}</div>` : ''}
                `;
            }
        },
        {
            data: 'start_date',
            name: 'user_subscriptions.start_date',
            className: 'tx-nowrap',
            render: (start, type, row) => {
                const end = row.end_date ? formatDate(row.end_date) : 'Lifetime / No expiry';
                const auto = row.auto_renew
                    ? '<span class="badge mt-1" style="background:rgba(16,185,129,.15);color:#34d399;font-size:.65rem;">Auto-Renew</span>'
                    : '';
                return `
                    <div style="font-size:.78rem;">${formatDate(start)}</div>
                    <div style="font-size:.7rem;color:var(--text-muted);">to ${end}</div>
                    ${auto ? `<div>${auto}</div>` : ''}
                `;
            }
        },
        {
            data: 'status_value',
            name: 'user_subscriptions.status',
            className: 'tx-nowrap',
            render: (status, type, row) => {
                if (!canEditSubscription) {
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
                            aria-label="Change subscription status"
                            data-id="${Number(row.id)}"
                            data-prev="${escapeHtml(status)}"
                        >${options}</select>
                    </div>
                `;
            }
        },
        {
            data: 'created_at',
            name: 'user_subscriptions.created_at',
            className: 'tx-nowrap',
            render: v => `<span style="font-size:.75rem;color:var(--text-muted);">${formatDate(v)}</span>`
        },
    ],
    order: [[0, 'desc']],
    pageLength: 10,
    language: { search: '', searchPlaceholder: 'Search user, org, email or plan…', zeroRecords: 'No subscriptions found.' },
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
        subscriptionsTable.ajax.reload();
    });
});

$('#filterStatus').on('change', function () {
    syncStatusPills($(this).val() || '');
    subscriptionsTable.ajax.reload();
});

$('#filterPlan, #filterProvider, #filterPaymentType').on('change', () => subscriptionsTable.ajax.reload());

$('#btnClearFilters').on('click', () => {
    $('#filterStatus, #filterPlan, #filterProvider, #filterPaymentType').val('');
    syncStatusPills('');
    subscriptionsTable.ajax.reload();
});

$('#adminSubscriptionsTable').on('change', '.js-status-select', function () {
    const id = Number($(this).data('id'));
    changeSubscriptionStatus(id, this);
});

function changeSubscriptionStatus(id, selectEl) {
    const newStatus = selectEl.value;
    const prevStatus = selectEl.getAttribute('data-prev') || newStatus;

    if (newStatus === prevStatus) return;

    selectEl.disabled = true;

    fetch(`/admin/subscriptions/${id}/status`, {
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
                showAdminAlert('danger', data.message || 'Failed to update subscription status.');
                return;
            }
            updateCounts(data.statusCounts, data.paidSummary);
            showAdminAlert('success', data.message || 'Subscription status updated.');
            subscriptionsTable.ajax.reload(null, false);
        })
        .catch(() => {
            selectEl.value = prevStatus;
            showAdminAlert('danger', 'Network error while updating status.');
        })
        .finally(() => {
            selectEl.disabled = false;
        });
}

// --- Assign Subscription / Custom Plan Modal Logic ---
const assignModalEl = document.getElementById('assignSubscriptionModal');
if (assignModalEl) {
    let userSearchTimer = null;
    const assignForm = document.getElementById('assignSubscriptionForm');
    const assignModeInput = document.getElementById('assignModeInput');
    const modeExistingSection = document.getElementById('modeExistingSection');
    const modeCustomSection = document.getElementById('modeCustomSection');
    const assignUserSearch = document.getElementById('assignUserSearch');
    const assignUserSelect = document.getElementById('assignUserId');
    const assignErrorBox = document.getElementById('assignModalError');
    const btnSubmitAssign = document.getElementById('btnSubmitAssign');

    function showModalError(msg) {
        if (!msg) {
            assignErrorBox.className = 'tx-alert tx-alert-danger d-none';
            assignErrorBox.textContent = '';
            return;
        }
        assignErrorBox.className = 'tx-alert tx-alert-danger';
        assignErrorBox.textContent = msg;
    }

    document.querySelectorAll('[data-assign-mode]').forEach(btn => {
        btn.addEventListener('click', () => {
            const mode = btn.getAttribute('data-assign-mode');
            assignModeInput.value = mode;
            document.querySelectorAll('[data-assign-mode]').forEach(b => b.classList.toggle('active', b === btn));
            modeExistingSection.classList.toggle('d-none', mode !== 'existing');
            modeCustomSection.classList.toggle('d-none', mode !== 'custom');
            modeCustomSection.classList.toggle('d-flex', mode === 'custom');
        });
    });

    document.querySelectorAll('.custom-feature-check').forEach(cb => {
        cb.addEventListener('change', () => {
            const valInput = cb.closest('.assign-feature-row').querySelector('.custom-feature-value');
            valInput.disabled = !cb.checked;
            if (cb.checked && !valInput.value) {
                valInput.value = 'Yes';
            } else if (!cb.checked) {
                valInput.value = '';
            }
        });
    });

    const customSelectAllBtn = document.getElementById('customSelectAllFeatures');
    if (customSelectAllBtn) {
        customSelectAllBtn.addEventListener('click', () => {
            const checks = Array.from(document.querySelectorAll('.custom-feature-check'));
            const allChecked = checks.every(c => c.checked);
            checks.forEach(c => {
                c.checked = !allChecked;
                c.dispatchEvent(new Event('change'));
            });
            customSelectAllBtn.textContent = allChecked ? 'Select All' : 'Deselect All';
        });
    }

    document.querySelectorAll('.js-duration-preset').forEach(btn => {
        btn.addEventListener('click', () => {
            const startVal = document.getElementById('assignStartDate').value;
            const daysAttr = btn.getAttribute('data-days');
            const endInput = document.getElementById('assignEndDate');
            if (daysAttr === 'lifetime') {
                endInput.value = '';
                return;
            }
            const base = startVal ? new Date(startVal) : new Date();
            base.setDate(base.getDate() + Number(daysAttr));
            endInput.value = base.toISOString().slice(0, 10);
        });
    });

    assignUserSearch.addEventListener('input', () => {
        clearTimeout(userSearchTimer);
        userSearchTimer = setTimeout(() => {
            const q = assignUserSearch.value.trim();
            fetch(`{{ route('admin.subscriptions.users-search') }}?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then(res => res.json())
                .then(json => {
                    const prev = assignUserSelect.value;
                    const rows = Array.isArray(json.data) ? json.data : [];
                    assignUserSelect.innerHTML = '<option value="">-- Choose User --</option>';
                    rows.forEach(u => {
                        const opt = document.createElement('option');
                        opt.value = u.id;
                        const orgSuffix = u.organization_name ? ` — ${u.organization_name}` : '';
                        opt.textContent = `${u.name} (${u.email})${orgSuffix}`;
                        assignUserSelect.appendChild(opt);
                    });
                    if (rows.some(u => String(u.id) === String(prev))) {
                        assignUserSelect.value = prev;
                    } else if (q && rows.length === 1) {
                        assignUserSelect.value = rows[0].id;
                    }
                })
                .catch(() => {});
        }, 250);
    });

    assignForm.addEventListener('submit', (e) => {
        e.preventDefault();
        showModalError('');

        const mode = assignModeInput.value;
        const featuresPayload = {};
        if (mode === 'custom') {
            document.querySelectorAll('.custom-feature-check').forEach(cb => {
                if (cb.checked) {
                    const id = cb.getAttribute('data-id');
                    const val = cb.closest('.assign-feature-row').querySelector('.custom-feature-value').value.trim();
                    featuresPayload[id] = { enabled: true, value: val || 'Yes' };
                }
            });
        }

        const payload = {
            user_id: assignUserSelect.value,
            mode,
            plan_id: mode === 'existing' ? document.getElementById('assignPlanId').value : null,
            custom_plan_name: mode === 'custom' ? document.getElementById('customPlanName').value.trim() : null,
            custom_price: mode === 'custom' ? (document.getElementById('customPrice').value || 0) : null,
            custom_currency: mode === 'custom' ? document.getElementById('customCurrency').value.trim() : null,
            custom_max_tournaments: mode === 'custom' ? (document.getElementById('customMaxTournaments').value || null) : null,
            custom_max_teams: mode === 'custom' ? (document.getElementById('customMaxTeams').value || null) : null,
            custom_description: mode === 'custom' ? (document.getElementById('customDescription').value.trim() || null) : null,
            features: featuresPayload,
            status: document.getElementById('assignStatus').value,
            start_date: document.getElementById('assignStartDate').value,
            end_date: document.getElementById('assignEndDate').value || null,
            reference_note: document.getElementById('assignReferenceNote').value.trim() || null,
            cancel_previous_active: document.getElementById('assignCancelPrevious').checked,
        };

        btnSubmitAssign.disabled = true;

        fetch(`{{ route('admin.subscriptions.store') }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': window.csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
        })
            .then(res => res.json().then(data => ({ ok: res.ok, data })))
            .then(({ ok, data }) => {
                if (!ok || !data.success) {
                    const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                    showModalError(firstErr || data.message || 'Failed to assign subscription.');
                    return;
                }

                updateCounts(data.statusCounts, data.paidSummary);
                showAdminAlert('success', data.message || 'Subscription assigned.');
                bootstrap.Modal.getOrCreateInstance(assignModalEl).hide();
                assignForm.reset();
                assignModeInput.value = 'existing';
                document.querySelector('[data-assign-mode="existing"]')?.click();
                subscriptionsTable.ajax.reload(null, false);
            })
            .catch(() => {
                showModalError('Network error while assigning subscription.');
            })
            .finally(() => {
                btnSubmitAssign.disabled = false;
            });
    });
}
</script>
@endpush

