@extends('layouts.app')
@section('title', 'Commands')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Commands</span>
@endsection

@section('content')
<style>
.cmd-cli {
    display: inline-block;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: .74rem;
    padding: .22rem .55rem;
    border-radius: var(--radius-sm);
    background: var(--bg);
    border: 1px solid var(--border);
    color: #93c5fd;
}
.cmd-icon-box {
    width: 40px;
    height: 40px;
    border-radius: var(--radius-sm);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.05rem;
    flex-shrink: 0;
}
.cmd-terminal {
    background: #090d16;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    overflow: hidden;
}
.cmd-terminal-pre {
    margin: 0;
    padding: 1rem 1.15rem;
    max-height: 360px;
    overflow: auto;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: .78rem;
    line-height: 1.55;
    color: #e2e8f0;
    white-space: pre-wrap;
    word-break: break-word;
}
.cmd-pill {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    padding: .28rem .65rem;
    border-radius: 99px;
    font-size: .72rem;
    font-weight: 600;
    background: var(--bg);
    border: 1px solid var(--border);
    color: var(--text-secondary);
}
.modal-content-tx {
    background-color: var(--surface) !important;
    border: 1px solid var(--border) !important;
    border-radius: var(--radius) !important;
    color: var(--text-primary) !important;
}
</style>

<div class="page-header mb-4">
    <div class="page-header-left">
        <h1 class="page-title">System Commands</h1>
        <p class="page-subtitle">Run whitelisted Artisan and Composer maintenance commands directly from the Admin Panel</p>
    </div>
</div>

{{-- Runtime & Cache Status Strip --}}
<div class="card-dark p-3 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="cmd-pill">
                <i class="bi bi-globe2 text-info"></i>
                Env: <strong class="text-light text-uppercase">{{ $cacheStatus['environment'] }}</strong>
            </span>
            <span class="cmd-pill">
                <i class="bi bi-filetype-php text-primary"></i>
                PHP <strong class="text-light">{{ $cacheStatus['php_version'] }}</strong>
            </span>
            <span class="cmd-pill">
                <i class="bi {{ $cacheStatus['config_cached'] ? 'bi-check-circle-fill text-success' : 'bi-dash-circle text-secondary' }}"></i>
                Config: <strong class="text-light">{{ $cacheStatus['config_cached'] ? 'Cached' : 'Live' }}</strong>
            </span>
            <span class="cmd-pill">
                <i class="bi {{ $cacheStatus['routes_cached'] ? 'bi-check-circle-fill text-success' : 'bi-dash-circle text-secondary' }}"></i>
                Routes: <strong class="text-light">{{ $cacheStatus['routes_cached'] ? 'Cached' : 'Live' }}</strong>
            </span>
            <span class="cmd-pill">
                <i class="bi {{ $cacheStatus['events_cached'] ? 'bi-check-circle-fill text-success' : 'bi-dash-circle text-secondary' }}"></i>
                Events: <strong class="text-light">{{ $cacheStatus['events_cached'] ? 'Cached' : 'Live' }}</strong>
            </span>
        </div>
        <span style="font-size:.72rem;color:var(--text-muted);">
            <i class="bi bi-shield-lock me-1"></i>Admin &amp; Super Admin only
        </span>
    </div>
</div>

@if($errors->has('command'))
    <div class="tx-alert tx-alert-danger mb-4">
        <i class="bi bi-exclamation-circle-fill"></i> {{ $errors->first('command') }}
    </div>
@endif

{{-- Command Output Console --}}
@if(is_array($commandResult))
    <div class="cmd-terminal mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2.5" style="background:var(--surface);border-bottom:1px solid var(--border);">
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if($commandResult['succeeded'])
                    <span class="badge text-bg-success"><i class="bi bi-check-circle me-1"></i>Success</span>
                @else
                    <span class="badge text-bg-danger"><i class="bi bi-x-circle me-1"></i>Failed (Exit {{ $commandResult['exit_code'] }})</span>
                @endif
                <span class="fw-semibold" style="font-size:.82rem;color:var(--text-primary);">{{ $commandResult['label'] }}</span>
                <code class="cmd-cli">{{ $commandResult['cli'] }}</code>
            </div>
            <div class="d-flex align-items-center gap-3" style="font-size:.72rem;color:var(--text-muted);">
                <span>{{ $commandResult['duration_ms'] }} ms</span>
                <span>{{ $commandResult['executed_at'] }}</span>
            </div>
        </div>
        <pre class="cmd-terminal-pre">{{ $commandResult['output'] }}</pre>
    </div>
@endif

{{-- Grouped Whitelisted Commands --}}
@foreach($commandGroups as $category => $commands)
    <div class="mb-4">
        <div class="mb-2 d-flex align-items-center gap-2">
            <span class="text-uppercase fw-semibold" style="font-size:.7rem;letter-spacing:.1em;color:var(--text-muted);">{{ $category }}</span>
        </div>

        <div class="row g-3">
            @foreach($commands as $cmd)
                @php
                    $toneColors = match ($cmd['tone']) {
                        'warning' => ['color' => '#f59e0b', 'bg' => 'rgba(245,158,11,.14)'],
                        'info'    => ['color' => '#38bdf8', 'bg' => 'rgba(56,189,248,.14)'],
                        'success' => ['color' => '#10b981', 'bg' => 'rgba(16,185,129,.14)'],
                        'accent'  => ['color' => '#f97316', 'bg' => 'rgba(249,115,22,.14)'],
                        default   => ['color' => '#94a3b8', 'bg' => 'rgba(148,163,184,.12)'],
                    };
                @endphp
                <div class="col-md-6">
                    <div class="card-dark p-4 h-100 d-flex flex-column justify-content-between gap-3">
                        <div class="d-flex align-items-start gap-3">
                            <div class="cmd-icon-box" style="background:{{ $toneColors['bg'] }};color:{{ $toneColors['color'] }};">
                                <i class="bi {{ $cmd['icon'] }}"></i>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold mb-1" style="font-size:.92rem;color:var(--text-primary);">
                                    {{ $cmd['label'] }}
                                </div>
                                <p class="mb-2" style="font-size:.79rem;color:var(--text-secondary);">
                                    {{ $cmd['description'] }}
                                </p>
                                <code class="cmd-cli js-cmd-cli-preview" data-base-cli="{{ $cmd['cli'] }}">{{ $cmd['cli'] }}</code>
                            </div>
                        </div>

                        <div class="pt-2" style="border-top:1px solid var(--border);">
                            <form
                                method="POST"
                                action="{{ route('commands.execute') }}"
                                class="js-command-form d-flex flex-column gap-2"
                                data-label="{{ $cmd['label'] }}"
                                data-cli="{{ $cmd['cli'] }}"
                                data-confirm="{{ $cmd['requiresConfirmation'] ? $cmd['confirmText'] : '' }}"
                            >
                                @csrf
                                <input type="hidden" name="command" value="{{ $cmd['key'] }}">
                                @if(!empty($cmd['requiresSeeder']))
                                    <div>
                                        <label for="seeder_class_{{ $cmd['key'] }}" class="form-label mb-1" style="font-size:.74rem;color:var(--text-secondary);">
                                            Seeder Class
                                        </label>
                                        <select
                                            id="seeder_class_{{ $cmd['key'] }}"
                                            name="seeder_class"
                                            class="form-select form-select-sm js-seeder-select"
                                            style="background:var(--bg-surface);color:var(--text-primary);border-color:var(--border);font-size:.8rem;"
                                        >
                                            @foreach($seederClasses as $seeder)
                                                <option value="{{ $seeder['key'] }}" data-fqcn="{{ $seeder['className'] }}">
                                                    {{ $seeder['label'] }} — {{ $seeder['description'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                                <div class="d-flex justify-content-end">
                                    <button
                                        type="submit"
                                        class="btn btn-sm px-3 py-1.5 fw-semibold js-run-btn"
                                        style="background:var(--accent);color:#fff;border:none;border-radius:var(--radius-sm);font-size:.78rem;"
                                    >
                                        <i class="bi bi-play-fill me-1"></i>
                                        <span class="js-btn-text">Run Command</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endforeach

{{-- Confirmation Modal --}}
<div class="modal fade" id="confirmCommandModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-tx">
            <div class="modal-header" style="border-bottom:1px solid var(--border);">
                <h5 class="modal-title fs-6 fw-bold">
                    <i class="bi bi-exclamation-triangle text-warning me-2"></i>Confirm Command Execution
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p id="confirmCommandMessage" class="mb-2" style="font-size:.86rem;color:var(--text-secondary);"></p>
                <code id="confirmCommandCli" class="cmd-cli"></code>
            </div>
            <div class="modal-footer" style="border-top:1px solid var(--border);">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="confirmCommandSubmitBtn" class="btn btn-sm fw-semibold" style="background:var(--accent);color:#fff;border:none;">
                    Yes, Execute
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    let pendingForm = null;
    const modalEl = document.getElementById('confirmCommandModal');
    const confirmModal = modalEl ? new bootstrap.Modal(modalEl) : null;
    const msgEl = document.getElementById('confirmCommandMessage');
    const cliEl = document.getElementById('confirmCommandCli');
    const confirmBtn = document.getElementById('confirmCommandSubmitBtn');

    function setLoadingState(form) {
        document.querySelectorAll('.js-run-btn').forEach(btn => {
            btn.disabled = true;
        });
        const activeBtn = form.querySelector('.js-run-btn');
        const activeLabel = form.querySelector('.js-btn-text');
        if (activeBtn && activeLabel) {
            activeLabel.textContent = 'Running...';
        }
    }

    function syncSeederCliPreview(selectEl) {
        const card = selectEl.closest('.card-dark');
        const form = selectEl.closest('.js-command-form');
        const option = selectEl.options[selectEl.selectedIndex];
        if (!card || !form || !option) return;

        const fqcn = option.dataset.fqcn || selectEl.value;
        const cli = `php artisan db:seed --class=${fqcn} --force`;
        form.dataset.cli = cli;
        form.dataset.confirm = `Run ${selectEl.value} against the active database now?`;

        const cliElInCard = card.querySelector('.js-cmd-cli-preview');
        if (cliElInCard) {
            cliElInCard.textContent = cli;
        }
    }

    document.querySelectorAll('.js-seeder-select').forEach(selectEl => {
        syncSeederCliPreview(selectEl);
        selectEl.addEventListener('change', () => syncSeederCliPreview(selectEl));
    });

    document.querySelectorAll('.js-command-form').forEach(form => {
        form.addEventListener('submit', function (event) {
            const confirmText = form.dataset.confirm || '';
            if (confirmText && form.dataset.confirmed !== '1' && confirmModal) {
                event.preventDefault();
                pendingForm = form;
                msgEl.textContent = confirmText;
                cliEl.textContent = form.dataset.cli || '';
                confirmModal.show();
                return;
            }
            setLoadingState(form);
        });
    });

    if (confirmBtn) {
        confirmBtn.addEventListener('click', function () {
            if (!pendingForm) return;
            pendingForm.dataset.confirmed = '1';
            confirmModal.hide();
            pendingForm.requestSubmit();
        });
    }
});
</script>
@endpush

