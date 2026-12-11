@extends('layouts.app')
@section('title', 'AI OCR Usage & Limits')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">AI OCR Usage &amp; Limits</span>
@endsection

@push('styles')
<style>
    .ai-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 1rem;
        margin-bottom: 1.25rem;
    }
    .ai-kpi-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 1rem 1.1rem;
    }
    .ai-progress-track {
        height: 6px;
        background: var(--bg);
        border-radius: 999px;
        overflow: hidden;
        margin-top: .55rem;
        border: 1px solid var(--border);
    }
    .ai-progress-bar {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, #38bdf8, #a855f7);
    }
    .ai-progress-bar.warn {
        background: linear-gradient(90deg, #f59e0b, #ef4444);
    }
    .status-pill-btn {
        background: var(--surface);
        border: 1px solid var(--border);
        color: var(--text-secondary);
        border-radius: 999px;
        padding: .32rem .75rem;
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
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">AI OCR Usage &amp; Quota Limits</h1>
        <p class="page-subtitle">Monitor Google Gemini Vision &amp; Tesseract OCR scans, token consumption, and configure daily/monthly safeguards</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <span class="badge {{ $settings['hasApiKey'] ? 'bg-success bg-opacity-25 text-success' : 'bg-danger bg-opacity-25 text-danger' }} px-3 py-2">
            <i class="bi {{ $settings['hasApiKey'] ? 'bi-key-fill' : 'bi-exclamation-triangle-fill' }} me-1"></i>
            {{ $settings['hasApiKey'] ? 'API Key Configured' : 'GEMINI_API_KEY Missing' }}
        </span>
        <span class="badge badge-muted px-3 py-2">
            Model: <strong class="ms-1 text-white">{{ $settings['geminiModel'] }}</strong>
        </span>
        <a href="https://aistudio.google.com/usage" target="_blank" rel="noopener" class="btn btn-muted btn-sm">
            <i class="bi bi-box-arrow-up-right me-1"></i> Google AI Studio Quota
        </a>
    </div>
</div>

@if(session('success'))
    <div class="tx-alert tx-alert-success mb-3">
        <i class="bi bi-check-circle-fill"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if($errors->any())
    <div class="tx-alert tx-alert-danger mb-3">
        <i class="bi bi-exclamation-circle-fill"></i>
        <span>{{ $errors->first() }}</span>
    </div>
@endif

{{-- Usage Summary KPI Cards --}}
<div class="ai-kpi-grid">
    <div class="ai-kpi-card">
        <div class="d-flex justify-content-between align-items-center">
            <span class="small text-secondary fw-semibold">Gemini Scans Today</span>
            <span class="small font-monospace text-info">{{ $metrics['today_images'] }} imgs</span>
        </div>
        <div class="mt-1 d-flex align-items-baseline gap-2">
            <span class="fs-4 fw-bold text-white font-monospace">{{ number_format($metrics['today_requests']) }}</span>
            <span class="small text-secondary">
                / {{ $settings['dailyGlobalLimit'] > 0 ? number_format($settings['dailyGlobalLimit']) : 'Unlimited' }}
            </span>
        </div>
        @if($settings['dailyGlobalLimit'] > 0)
            <div class="ai-progress-track">
                <div class="ai-progress-bar {{ $percentages['dailyRequests'] >= 85 ? 'warn' : '' }}" style="width: {{ $percentages['dailyRequests'] }}%;"></div>
            </div>
        @endif
    </div>

    <div class="ai-kpi-card">
        <div class="d-flex justify-content-between align-items-center">
            <span class="small text-secondary fw-semibold">Gemini Scans This Month</span>
            <span class="small font-monospace text-info">{{ $metrics['month_images'] }} imgs</span>
        </div>
        <div class="mt-1 d-flex align-items-baseline gap-2">
            <span class="fs-4 fw-bold text-white font-monospace">{{ number_format($metrics['month_requests']) }}</span>
            <span class="small text-secondary">
                / {{ $settings['monthlyGlobalLimit'] > 0 ? number_format($settings['monthlyGlobalLimit']) : 'Unlimited' }}
            </span>
        </div>
        @if($settings['monthlyGlobalLimit'] > 0)
            <div class="ai-progress-track">
                <div class="ai-progress-bar {{ $percentages['monthlyRequests'] >= 85 ? 'warn' : '' }}" style="width: {{ $percentages['monthlyRequests'] }}%;"></div>
            </div>
        @endif
    </div>

    <div class="ai-kpi-card">
        <div class="d-flex justify-content-between align-items-center">
            <span class="small text-secondary fw-semibold">Tokens Used This Month</span>
            <span class="small font-monospace text-secondary">Today: {{ number_format($metrics['today_tokens']) }}</span>
        </div>
        <div class="mt-1 d-flex align-items-baseline gap-2">
            <span class="fs-4 fw-bold text-white font-monospace">{{ number_format($metrics['month_tokens']) }}</span>
            <span class="small text-secondary">
                / {{ $settings['monthlyTokenLimit'] > 0 ? number_format($settings['monthlyTokenLimit']) : 'Unlimited' }}
            </span>
        </div>
        <div class="small text-secondary mt-1" style="font-size:.72rem;">
            In: {{ number_format($metrics['month_prompt_tokens']) }} · Out: {{ number_format($metrics['month_candidates_tokens']) }}
        </div>
        @if($settings['monthlyTokenLimit'] > 0)
            <div class="ai-progress-track">
                <div class="ai-progress-bar {{ $percentages['monthlyTokens'] >= 85 ? 'warn' : '' }}" style="width: {{ $percentages['monthlyTokens'] }}%;"></div>
            </div>
        @endif
    </div>

    <div class="ai-kpi-card">
        <div class="d-flex justify-content-between align-items-center">
            <span class="small text-secondary fw-semibold">Errors &amp; Offline Usage</span>
            <span class="small font-monospace text-secondary">This Month</span>
        </div>
        <div class="mt-1 d-flex align-items-baseline gap-3">
            <div>
                <span class="fs-4 fw-bold {{ $metrics['month_errors'] > 0 ? 'text-warning' : 'text-white' }} font-monospace">{{ number_format($metrics['month_errors']) }}</span>
                <span class="small text-secondary">AI errors</span>
            </div>
            <div>
                <span class="fs-5 fw-bold text-info font-monospace">{{ number_format($metrics['tesseract_month']) }}</span>
                <span class="small text-secondary">Tesseract scans</span>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    {{-- AI Limit Settings --}}
    <div class="col-lg-7">
        <div class="card-dark p-3 p-sm-4 h-100">
            <h5 class="fw-bold mb-1"><i class="bi bi-sliders me-2" style="color:var(--accent);"></i>AI Quota &amp; Limit Controls</h5>
            <p class="small text-secondary mb-3">Set <code>0</code> for unlimited. When a limit is reached, organizers automatically fall back to free Offline Tesseract OCR.</p>

            <form method="POST" action="{{ route('admin.ai-usage.settings') }}">
                @csrf
                @method('PUT')

                <div class="form-check form-switch mb-3">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        id="geminiEnabledSwitch"
                        name="gemini_enabled"
                        value="1"
                        @checked($settings['geminiEnabled'])
                    >
                    <label class="form-check-label fw-semibold" for="geminiEnabledSwitch">
                        Enable AI Vision OCR (Google Gemini) for Organizers
                    </label>
                    <div class="form-text text-secondary" style="font-size:.75rem;">Match result screenshot OCR only.</div>
                </div>

                <div class="form-check form-switch mb-3">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        id="tournamentCopilotEnabledSwitch"
                        name="tournament_copilot_enabled"
                        value="1"
                        @checked($settings['tournamentCopilotEnabled'] ?? true)
                    >
                    <label class="form-check-label fw-semibold" for="tournamentCopilotEnabledSwitch">
                        Enable AI Tournament Setup Copilot for Organizers
                    </label>
                    <div class="form-text text-secondary" style="font-size:.75rem;">Plain-English tournament setup, clone, roster seed, and stage blueprints.</div>
                </div>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <label for="dailyGlobalLimit" class="form-label small fw-semibold">Global Daily AI Scans Limit</label>
                        <input type="number" id="dailyGlobalLimit" name="daily_global_limit" min="0" class="form-control" value="{{ old('daily_global_limit', $settings['dailyGlobalLimit']) }}" required>
                    </div>
                    <div class="col-sm-6">
                        <label for="dailyPerOrganizerLimit" class="form-label small fw-semibold">Per-Organizer Daily AI Limit</label>
                        <input type="number" id="dailyPerOrganizerLimit" name="daily_per_organizer_limit" min="0" class="form-control" value="{{ old('daily_per_organizer_limit', $settings['dailyPerOrganizerLimit']) }}" required>
                    </div>
                    <div class="col-sm-6">
                        <label for="monthlyGlobalLimit" class="form-label small fw-semibold">Global Monthly AI Scans Limit</label>
                        <input type="number" id="monthlyGlobalLimit" name="monthly_global_limit" min="0" class="form-control" value="{{ old('monthly_global_limit', $settings['monthlyGlobalLimit']) }}" required>
                    </div>
                    <div class="col-sm-6">
                        <label for="monthlyTokenLimit" class="form-label small fw-semibold">Monthly Total Token Budget</label>
                        <input type="number" id="monthlyTokenLimit" name="monthly_token_limit" min="0" class="form-control" value="{{ old('monthly_token_limit', $settings['monthlyTokenLimit']) }}" required>
                    </div>
                </div>

                <div class="mt-3 d-flex justify-content-end">
                    <button type="submit" class="btn btn-accent btn-sm fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Save AI Limits
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Top Organizers This Month --}}
    <div class="col-lg-5">
        <div class="card-dark p-3 p-sm-4 h-100">
            <h5 class="fw-bold mb-1"><i class="bi bi-trophy me-2" style="color:var(--accent);"></i>Top AI Organizers (This Month)</h5>
            <p class="small text-secondary mb-3">Organizers using Gemini Vision OCR most frequently.</p>

            @if($topOrganizers->isEmpty())
                <div class="text-secondary small py-4 text-center">No Gemini AI scans recorded yet this month.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-dark table-sm align-middle mb-0" style="font-size:.82rem;">
                        <thead>
                            <tr>
                                <th>Organizer</th>
                                <th class="text-end">Scans</th>
                                <th class="text-end">Imgs</th>
                                <th class="text-end">Tokens</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($topOrganizers as $row)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-white">{{ $row->user?->name ?? 'Unknown' }}</div>
                                        <div class="text-secondary" style="font-size:.72rem;">{{ $row->user?->organization?->name ?? $row->user?->email }}</div>
                                    </td>
                                    <td class="text-end font-monospace">{{ number_format((int) $row->scans_count) }}</td>
                                    <td class="text-end font-monospace">{{ number_format((int) $row->images_sum) }}</td>
                                    <td class="text-end font-monospace text-info">{{ number_format((int) $row->tokens_sum) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Filters & Scan Log DataTable --}}
<div class="card-dark p-3 mb-3">
    <div class="d-flex flex-wrap gap-2 align-items-end justify-content-between">
        <div class="d-flex flex-wrap gap-2 align-items-end">
            <div>
                <label for="filterDriver" class="form-label mb-1" style="font-size:.75rem;">OCR Engine</label>
                <select id="filterDriver" class="form-control" style="min-width:160px;">
                    <option value="">All Engines</option>
                    @foreach($drivers as $driverEnum)
                        <option value="{{ $driverEnum->value }}">{{ $driverEnum->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filterStatus" class="form-label mb-1" style="font-size:.75rem;">Status</label>
                <select id="filterStatus" class="form-control" style="min-width:150px;">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $statusEnum)
                        <option value="{{ $statusEnum->value }}">{{ $statusEnum->label() }}</option>
                    @endforeach
                </select>
            </div>
            <button type="button" id="btnClearAiFilters" class="btn btn-muted btn-sm" style="height:38px;">Clear</button>
        </div>
        <span class="small text-secondary">Note: Exact upstream Google billing/free-tier remaining balance is only visible in Google AI Studio.</span>
    </div>
</div>

<div class="card-dark p-2 p-sm-3">
    <div class="table-responsive-tx">
        <table id="adminAiUsageTable" class="table table-dark w-100">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Organizer</th>
                    <th>Match</th>
                    <th>Engine &amp; Model</th>
                    <th>Images</th>
                    <th>Tokens (In / Out / Total)</th>
                    <th>Speed</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
function escapeAiHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

$(function () {
    const table = $('#adminAiUsageTable').DataTable({
        processing: true,
        serverSide: true,
        order: [[0, 'desc']],
        ajax: {
            url: '{{ route('admin.ai-usage.datatable') }}',
            data: function (d) {
                d.driver = $('#filterDriver').val();
                d.status = $('#filterStatus').val();
            },
        },
        columns: [
            { data: 'id', name: 'id', width: '55px' },
            {
                data: 'organizer_name',
                name: 'organizer_name',
                render: function (data, type, row) {
                    const org = row.organization_name ? `<div class="small text-secondary">${escapeAiHtml(row.organization_name)}</div>` : '';
                    return `<div class="fw-semibold text-white">${escapeAiHtml(data)}</div><div class="small text-secondary">${escapeAiHtml(row.organizer_email)}</div>${org}`;
                },
            },
            { data: 'match_label', name: 'match_id', orderable: false },
            {
                data: 'driver_value',
                name: 'driver',
                render: function (data, type, row) {
                    const isGemini = data === 'gemini';
                    const badgeCls = isGemini ? 'bg-info bg-opacity-25 text-info' : 'bg-secondary bg-opacity-25 text-light';
                    const sourceBadge = isGemini
                        ? `<span class="badge ${row.key_source === 'personal' ? 'bg-success bg-opacity-25 text-success' : 'bg-secondary bg-opacity-25 text-secondary'} ms-1">${row.key_source === 'personal' ? 'Personal Key' : 'System .env'}</span>`
                        : '';
                    const featureBadge = row.feature === 'tournament_copilot'
                        ? '<span class="badge bg-primary bg-opacity-25 text-primary ms-1">Setup Copilot</span>'
                        : '';
                    return `<span class="badge ${badgeCls}">${escapeAiHtml(isGemini ? 'Gemini AI' : 'Tesseract')}</span>${sourceBadge}${featureBadge}<div class="small text-secondary font-monospace mt-1">${escapeAiHtml(row.model || '')}</div>`;
                },
            },
            {
                data: 'images_count',
                name: 'images_count',
                render: (data) => `<span class="font-monospace">${Number(data || 0)}</span>`,
            },
            {
                data: 'total_tokens',
                name: 'total_tokens',
                render: function (data, type, row) {
                    if (row.driver_value !== 'gemini') {
                        return '<span class="text-secondary small">Local (0)</span>';
                    }
                    return `<div class="fw-bold font-monospace text-info">${Number(data || 0).toLocaleString()}</div><div class="small text-secondary font-monospace">${Number(row.prompt_tokens || 0).toLocaleString()} / ${Number(row.candidates_tokens || 0).toLocaleString()}</div>`;
                },
            },
            {
                data: 'duration_ms',
                name: 'duration_ms',
                render: (data) => `<span class="font-monospace small">${(Number(data || 0) / 1000).toFixed(2)}s</span>`,
            },
            {
                data: 'status_value',
                name: 'status',
                render: function (data, type, row) {
                    const cls = data === 'success'
                        ? 'bg-success bg-opacity-25 text-success'
                        : (data === 'rate_limited' ? 'bg-warning bg-opacity-25 text-warning' : 'bg-danger bg-opacity-25 text-danger');
                    const err = row.error_message ? `<div class="small text-danger mt-1" style="max-width:210px;white-space:normal;">${escapeAiHtml(row.error_message)}</div>` : '';
                    return `<span class="badge ${cls}">${escapeAiHtml(row.status_label)}</span>${err}`;
                },
            },
            { data: 'created_label', name: 'created_at', className: 'text-nowrap small text-secondary' },
        ],
    });

    $('#filterDriver, #filterStatus').on('change', () => table.ajax.reload());
    $('#btnClearAiFilters').on('click', function () {
        $('#filterDriver').val('');
        $('#filterStatus').val('');
        table.ajax.reload();
    });
});
</script>
@endpush

