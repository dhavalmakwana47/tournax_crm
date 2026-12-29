@extends('layouts.app')
@section('title', $template->name)

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <a href="{{ route('templates.index') }}">Templates</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">{{ $template->name }}</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center gap-2">
        <a href="{{ route('templates.index') }}" class="back-link"><i class="bi bi-arrow-left"></i></a>
        <div>
            <h1 class="page-title">{{ $template->name }}</h1>
            <p class="page-subtitle">Template details</p>
        </div>
    </div>
    <div class="page-actions d-flex align-items-center gap-2">
        <a href="{{ route('templates.export-one', $template) }}" class="btn btn-muted btn-sm">
            <i class="bi bi-download me-1"></i> Export JSON
        </a>
        @can('templates.edit')
        <a href="{{ route('templates.edit', $template) }}" class="btn btn-accent btn-sm">
            <i class="bi bi-pencil me-1"></i> Edit
        </a>
        @endcan
    </div>
</div>

<div class="row g-3">
    {{-- Details --}}
    <div class="col-lg-6">
        <div class="card-dark p-4">
            <div class="module-header mb-3">
                <span style="font-size:.7rem;font-weight:700;color:var(--text-muted);letter-spacing:1px;text-transform:uppercase;">Details</span>
            </div>

            <div class="mb-4 d-flex align-items-center gap-3">
                <div style="width:64px;height:64px;border-radius:10px;background:var(--surface-2);border:1px solid var(--border);overflow:hidden;flex-shrink:0;display:flex;align-items:center;justify-content:center;">
                    @if($template->thumbnail)
                        <img src="{{ filter_var($template->thumbnail, FILTER_VALIDATE_URL) ? $template->thumbnail : url('storage/'.$template->thumbnail) }}"
                             style="width:100%;height:100%;object-fit:cover;"
                             onerror="this.parentElement.innerHTML='<i class=\'bi bi-image\' style=\'font-size:1.5rem;color:var(--text-muted);\'></i>'">
                    @else
                        <i class="bi bi-image" style="font-size:1.5rem;color:var(--text-muted);"></i>
                    @endif
                </div>
                <div>
                    <div style="font-size:1.1rem;font-weight:700;">{{ $template->name }}</div>
                    <span class="badge" style="background:rgba(139,92,246,.12);color:var(--accent);font-size:.7rem;">
                        {{ ucwords(str_replace('_', ' ', $template->category_type?->value ?? $template->category_type)) }}
                    </span>
                </div>
            </div>

            <div style="display:flex;flex-direction:column;gap:.75rem;">
                <div style="display:flex;justify-content:space-between;font-size:.85rem;">
                    <span style="color:var(--text-muted);">Dimensions</span>
                    <span style="font-weight:600;">{{ $template->width }} × {{ $template->height }} px</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:.85rem;">
                    <span style="color:var(--text-muted);">Layers</span>
                    <span class="badge badge-muted">{{ $template->layers_count }}</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:.85rem;">
                    <span style="color:var(--text-muted);">Created</span>
                    <span>{{ $template->created_at?->format('d M Y, H:i') }}</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:.85rem;">
                    <span style="color:var(--text-muted);">Updated</span>
                    <span>{{ $template->updated_at?->format('d M Y, H:i') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- JSON Preview --}}
    <div class="col-lg-6">
        <div class="card-dark p-4" style="height:100%;">
            <div class="module-header mb-3">
                <span style="font-size:.7rem;font-weight:700;color:var(--text-muted);letter-spacing:1px;text-transform:uppercase;">JSON Data</span>
            </div>
            <pre id="jsonPreview" style="background:var(--surface-2);border:1px solid var(--border);border-radius:8px;padding:1rem;font-size:.75rem;color:var(--text-secondary);overflow:auto;max-height:320px;margin:0;"></pre>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const raw = @json($template->json_data);
document.getElementById('jsonPreview').textContent = JSON.stringify(raw, null, 2);
</script>
@endpush
