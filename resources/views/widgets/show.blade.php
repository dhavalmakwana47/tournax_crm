@extends('layouts.app')

@section('title', 'Widget Template Inspector – ' . $template->name)

@section('breadcrumb')
<a href="{{ url('/dashboard') }}">Home</a>
<span class="divider">/</span>
<a href="{{ route('admin.widgets.index') }}">Widgets</a>
<span class="divider">/</span>
<span>Widget Details</span>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 fw-bold text-white"><i class="bi bi-eye text-primary me-2"></i>Widget Inspector: {{ $template->name }}</h4>
        <p class="text-secondary small mb-0">Slug: <code class="text-primary">{{ $template->slug }}</code> | Category: <span class="badge bg-dark border border-secondary">{{ $template->category?->name ?? 'General' }}</span></p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.widgets.index') }}" class="btn btn-outline-secondary btn-sm px-3">Back to Listing</a>
        @can('widgets.edit')
        <a href="{{ route('admin.widgets.edit', $template->id) }}" class="btn btn-warning btn-sm rounded-pill px-4 fw-bold text-dark"><i class="bi bi-pencil me-1"></i> Edit Configuration</a>
        @endcan
    </div>
</div>

<div class="row g-4">
    {{-- Left Column: Details & Assets --}}
    <div class="col-lg-8">
        {{-- Metadata Overview Card --}}
        <div class="card bg-dark border-secondary border-opacity-25 mb-4 shadow-sm">
            <div class="card-header bg-dark border-secondary border-opacity-25 py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 text-white fw-bold"><i class="bi bi-info-circle text-primary me-2"></i>Template Summary</h6>
                <div>
                    @if($template->status->value === 'published')
                        <span class="badge bg-success">PUBLISHED</span>
                    @elseif($template->status->value === 'draft')
                        <span class="badge bg-warning text-dark">DRAFT</span>
                    @else
                        <span class="badge bg-danger">ARCHIVED</span>
                    @endif

                    @if($template->is_premium)
                        <span class="badge bg-warning text-dark ms-1"><i class="bi bi-star-fill me-1"></i>PRO</span>
                    @else
                        <span class="badge bg-dark border border-secondary text-secondary ms-1">FREE</span>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <span class="text-secondary micro-text d-block">Widget Type</span>
                        <span class="text-white fw-bold">{{ $template->widgetType?->name }}</span>
                    </div>
                    <div class="col-md-3">
                        <span class="text-secondary micro-text d-block">Version</span>
                        <span class="badge bg-secondary font-monospace">{{ $template->version }}</span>
                    </div>
                    <div class="col-md-3">
                        <span class="text-secondary micro-text d-block">Min App Build</span>
                        <span class="text-white font-monospace">{{ $template->min_app_version }}</span>
                    </div>
                    <div class="col-md-3">
                        <span class="text-secondary micro-text d-block">Total Assets</span>
                        <span class="badge bg-info text-dark fw-bold">{{ $template->assets->count() }} Files</span>
                    </div>
                    <div class="col-12 mt-3">
                        <span class="text-secondary micro-text d-block">SHA-256 Checksum</span>
                        <code class="text-success small bg-black p-2 rounded d-block border border-secondary">{{ $template->checksum_sha256 }}</code>
                    </div>
                </div>
            </div>
        </div>

        {{-- Asset Files Gallery --}}
        <div class="card bg-dark border-secondary border-opacity-25 mb-4 shadow-sm">
            <div class="card-header bg-dark border-secondary border-opacity-25 py-3">
                <h6 class="mb-0 text-white fw-bold"><i class="bi bi-images text-info me-2"></i>Attached Assets & CDN Manifest</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-dark table-hover mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Key</th>
                                <th>File Name</th>
                                <th>Size</th>
                                <th>Mime Type</th>
                                <th>Asset URL</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($template->assets as $asset)
                            <tr>
                                <td><span class="badge bg-primary font-monospace">{{ $asset->asset_key }}</span></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        @if(str_contains($asset->mime_type, 'image'))
                                            <img src="{{ $asset->url }}" class="rounded me-2" style="width:28px; height:28px; object-fit:contain;">
                                        @else
                                            <i class="bi bi-file-code text-info me-2"></i>
                                        @endif
                                        <span class="text-white small fw-bold">{{ $asset->file_name }}</span>
                                    </div>
                                </td>
                                <td><span class="text-secondary micro-text">{{ round($asset->file_size / 1024, 1) }} KB</span></td>
                                <td><span class="badge bg-dark border border-secondary micro-text">{{ $asset->mime_type }}</span></td>
                                <td>
                                    <a href="{{ $asset->url }}" target="_blank" class="btn btn-outline-info btn-sm micro-text">
                                        <i class="bi bi-box-arrow-up-right me-1"></i> Open File
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-secondary py-3">No assets attached</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Version History Audit Trail --}}
        <div class="card bg-dark border-secondary border-opacity-25 shadow-sm">
            <div class="card-header bg-dark border-secondary border-opacity-25 py-3">
                <h6 class="mb-0 text-white fw-bold"><i class="bi bi-clock-history text-warning me-2"></i>Version Audit History</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-dark table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Version</th>
                                <th>Changelog / Note</th>
                                <th>Published By</th>
                                <th>Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($template->versions as $ver)
                            <tr>
                                <td><span class="badge bg-secondary font-monospace">{{ $ver->version }}</span></td>
                                <td class="text-white small">{{ $ver->changelog ?? 'Configuration update' }}</td>
                                <td class="text-secondary small">{{ $ver->creator?->name ?? 'System' }}</td>
                                <td class="text-secondary micro-text">{{ $ver->created_at?->format('M d, Y H:i:s') }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="text-center text-secondary py-3">No version logs recorded</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Column Pretty JSON Viewer --}}
    <div class="col-lg-4">
        <div class="card bg-dark border-secondary border-opacity-25 shadow-sm sticky-top" style="top: 20px;">
            <div class="card-header bg-dark border-secondary border-opacity-25 py-3">
                <h6 class="mb-0 text-white fw-bold"><i class="bi bi-code-square text-success me-2"></i>Full API Payload Viewer</h6>
            </div>
            <div class="card-body p-2">
                <pre class="bg-black text-success p-3 rounded border border-secondary font-monospace mb-0" style="max-height:600px; overflow:auto; font-size:11px;">{{ json_encode([
                    'id' => $template->id,
                    'type' => $template->widgetType?->slug,
                    'slug' => $template->slug,
                    'name' => $template->name,
                    'is_premium' => (bool)$template->is_premium,
                    'version' => $template->version,
                    'checksum_sha256' => $template->checksum_sha256,
                    'colors' => $template->colors_config,
                    'layout' => $template->layout_config,
                    'typography' => $template->typography_config,
                ], JSON_PRETTY_PRINT) }}</pre>
            </div>
        </div>
    </div>
</div>
@endsection
