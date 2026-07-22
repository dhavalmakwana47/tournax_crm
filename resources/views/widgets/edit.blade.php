@extends('layouts.app')

@section('title', 'Edit Widget Template – ' . $template->name)

@section('breadcrumb')
<a href="{{ url('/dashboard') }}">Home</a>
<span class="divider">/</span>
<a href="{{ route('admin.widgets.index') }}">Widgets</a>
<span class="divider">/</span>
<span>Edit Widget</span>
@endsection

@section('content')
<form action="{{ route('admin.widgets.update', $template->id) }}" method="POST" enctype="multipart/form-data" id="widgetEditForm">
    @csrf
    @method('PUT')

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold text-white"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Widget Template: {{ $template->name }}</h4>
            <p class="text-secondary small mb-0">Slug: <code class="text-primary">{{ $template->slug }}</code> | Current Version: <span class="badge bg-secondary">{{ $template->version }}</span></p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.widgets.index') }}" class="btn btn-outline-secondary btn-sm px-3">Cancel</a>
            <button type="submit" class="btn btn-warning btn-sm rounded-pill px-4 fw-bold text-dark"><i class="bi bi-check-lg me-1"></i> Update Configuration</button>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            {{-- Basic Metadata --}}
            <div class="card bg-dark border-secondary border-opacity-25 mb-4 shadow-sm">
                <div class="card-header bg-dark border-secondary border-opacity-25 py-3">
                    <h6 class="mb-0 text-white fw-bold"><i class="bi bi-info-circle text-primary me-2"></i>1. Metadata</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-semibold">Widget Name *</label>
                            <input type="text" name="name" class="form-control bg-black text-white border-secondary" value="{{ old('name', $template->name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-semibold">Slug *</label>
                            <input type="text" name="slug" class="form-control bg-black text-white border-secondary font-monospace" value="{{ old('slug', $template->slug) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-semibold">Widget Type *</label>
                            <select name="widget_type_id" class="form-select bg-black text-white border-secondary" required>
                                @foreach($types as $type)
                                    <option value="{{ $type->id }}" {{ $template->widget_type_id == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-semibold">Category</label>
                            <select name="widget_category_id" class="form-select bg-black text-white border-secondary">
                                <option value="">None / General</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ $template->widget_category_id == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-semibold">Version Bump *</label>
                            <input type="text" name="version" class="form-control bg-black text-white border-secondary font-monospace" value="{{ old('version', $template->version) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-semibold">Status *</label>
                            <select name="status" class="form-select bg-black text-white border-secondary" required>
                                <option value="published" {{ $template->status->value == 'published' ? 'selected' : '' }}>Published</option>
                                <option value="draft" {{ $template->status->value == 'draft' ? 'selected' : '' }}>Draft</option>
                                <option value="archived" {{ $template->status->value == 'archived' ? 'selected' : '' }}>Archived</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-semibold">Access Tier</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="is_premium" value="1" id="isPremiumSwitch" {{ $template->is_premium ? 'checked' : '' }}>
                                <label class="form-check-label text-white small" for="isPremiumSwitch">Require PRO Subscription</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-semibold">Min App Version</label>
                            <input type="text" name="min_app_version" class="form-control bg-black text-white border-secondary font-monospace" value="{{ $template->min_app_version }}">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 2: Visual Token Configurator Tabs --}}
            @php
                $colors = $template->colors_config ?? [];
                $layout = $template->layout_config ?? [];
                $typography = $template->typography_config ?? [];
                $padding = $layout['padding'] ?? [];
                $blur = $layout['blur_effect'] ?? [];
                $overlay = $layout['overlay'] ?? [];
            @endphp
            <div class="card bg-dark border-secondary border-opacity-25 mb-4 shadow-sm">
                <div class="card-header bg-dark border-secondary border-opacity-25 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h6 class="mb-0 text-white fw-bold"><i class="bi bi-sliders text-warning me-2"></i>2. Visual Design Token Configurator</h6>
                    <ul class="nav nav-pills card-header-pills" id="configTabs" role="tablist">
                        <li class="nav-item"><button class="nav-link active btn-sm micro-text py-1 px-3" data-bs-toggle="tab" data-bs-target="#tabColors" type="button">Theme Colors</button></li>
                        <li class="nav-item"><button class="nav-link btn-sm micro-text py-1 px-3" data-bs-toggle="tab" data-bs-target="#tabLayout" type="button">Layout & Dimensions</button></li>
                        <li class="nav-item"><button class="nav-link btn-sm micro-text py-1 px-3" data-bs-toggle="tab" data-bs-target="#tabEffects" type="button">Effects & Overlays</button></li>
                        <li class="nav-item"><button class="nav-link btn-sm micro-text py-1 px-3" data-bs-toggle="tab" data-bs-target="#tabTypography" type="button">Typography</button></li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content" id="configTabsContent">
                        {{-- Tab 1: Colors --}}
                        <div class="tab-pane fade show active" id="tabColors">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Primary Accent</label>
                                    <input type="color" id="primaryColorInput" class="form-control form-control-color bg-black border-secondary w-100" value="{{ $colors['primary_color'] ?? '#00FFCC' }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Secondary Accent</label>
                                    <input type="color" id="secondaryColorInput" class="form-control form-control-color bg-black border-secondary w-100" value="{{ $colors['secondary_color'] ?? '#FF0055' }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Accent Highlight</label>
                                    <input type="color" id="accentColorInput" class="form-control form-control-color bg-black border-secondary w-100" value="{{ $colors['accent_color'] ?? '#FFE600' }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Canvas Background</label>
                                    <input type="color" id="bgColorInput" class="form-control form-control-color bg-black border-secondary w-100" value="{{ $colors['background_color'] ?? '#0D0E15' }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Card Row Background</label>
                                    <input type="color" id="cardBgInput" class="form-control form-control-color bg-black border-secondary w-100" value="{{ $colors['card_background'] ?? '#161922' }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Card Border Color</label>
                                    <input type="color" id="cardBorderColorInput" class="form-control form-control-color bg-black border-secondary w-100" value="{{ $colors['card_border_color'] ?? '#2A2F3D' }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Text Primary</label>
                                    <input type="color" id="textPrimaryInput" class="form-control form-control-color bg-black border-secondary w-100" value="{{ $colors['text_primary'] ?? '#FFFFFF' }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Text Secondary</label>
                                    <input type="color" id="textSecondaryInput" class="form-control form-control-color bg-black border-secondary w-100" value="{{ $colors['text_secondary'] ?? '#8A94A6' }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Slot Badge Color</label>
                                    <input type="color" id="slotBadgeColorInput" class="form-control form-control-color bg-black border-secondary w-100" value="{{ $colors['slot_badge_color'] ?? '#00FFCC' }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Badge Text Color</label>
                                    <input type="color" id="slotBadgeTextColorInput" class="form-control form-control-color bg-black border-secondary w-100" value="{{ $colors['slot_badge_text_color'] ?? '#000000' }}">
                                </div>
                            </div>
                        </div>

                        {{-- Tab 2: Layout & Geometry --}}
                        <div class="tab-pane fade" id="tabLayout">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Aspect Ratio</label>
                                    <input type="number" step="0.1" id="aspectRatioInput" class="form-control form-control-sm bg-black text-white border-secondary" value="{{ $layout['aspect_ratio'] ?? '1.0' }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Card Height (px)</label>
                                    <input type="number" id="cardHeightInput" class="form-control form-control-sm bg-black text-white border-secondary" value="{{ $layout['card_height'] ?? '38' }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Card Border Radius (px)</label>
                                    <input type="number" step="0.5" id="cardRadiusInput" class="form-control form-control-sm bg-black text-white border-secondary" value="{{ $layout['card_border_radius'] ?? '6.0' }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Card Border Width (px)</label>
                                    <input type="number" step="0.5" id="cardBorderWidthInput" class="form-control form-control-sm bg-black text-white border-secondary" value="{{ $layout['card_border_width'] ?? '1.0' }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Header Height (px)</label>
                                    <input type="number" id="headerHeightInput" class="form-control form-control-sm bg-black text-white border-secondary" value="{{ $layout['header_height'] ?? '70' }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Footer Height (px)</label>
                                    <input type="number" id="footerHeightInput" class="form-control form-control-sm bg-black text-white border-secondary" value="{{ $layout['footer_height'] ?? '30' }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Padding Top / Bottom</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" id="paddingTopInput" class="form-control bg-black text-white border-secondary" value="{{ $padding['top'] ?? '20' }}" placeholder="Top">
                                        <input type="number" id="paddingBottomInput" class="form-control bg-black text-white border-secondary" value="{{ $padding['bottom'] ?? '20' }}" placeholder="Bottom">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Padding Left / Right</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" id="paddingLeftInput" class="form-control bg-black text-white border-secondary" value="{{ $padding['left'] ?? '24' }}" placeholder="Left">
                                        <input type="number" id="paddingRightInput" class="form-control bg-black text-white border-secondary" value="{{ $padding['right'] ?? '24' }}" placeholder="Right">
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Tab 3: Effects & Overlays --}}
                        <div class="tab-pane fade" id="tabEffects">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label text-secondary micro-text">Backdrop Blur</label>
                                    <div class="form-check form-switch mt-1">
                                        <input class="form-check-input" type="checkbox" id="blurEnabledSwitch" {{ !empty($blur['enabled']) ? 'checked' : '' }}>
                                        <label class="form-check-label text-white small" for="blurEnabledSwitch">Enable Blur Effect</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label text-secondary micro-text">Blur Sigma X</label>
                                    <input type="number" step="0.5" id="blurSigmaXInput" class="form-control form-control-sm bg-black text-white border-secondary" value="{{ $blur['sigma_x'] ?? '8.0' }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label text-secondary micro-text">Blur Sigma Y</label>
                                    <input type="number" step="0.5" id="blurSigmaYInput" class="form-control form-control-sm bg-black text-white border-secondary" value="{{ $blur['sigma_y'] ?? '8.0' }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-secondary micro-text d-flex justify-content-between">
                                        <span>Dark Overlay Opacity</span>
                                        <span id="darkOpacityValue" class="text-info fw-bold">{{ number_format($overlay['dark_opacity'] ?? 0.45, 2) }}</span>
                                    </label>
                                    <input type="range" class="form-range" id="darkOpacityRange" min="0" max="1" step="0.05" value="{{ $overlay['dark_opacity'] ?? '0.45' }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-secondary micro-text">Gradient Overlay</label>
                                    <div class="form-check form-switch mt-1">
                                        <input class="form-check-input" type="checkbox" id="gradientEnabledSwitch" {{ !empty($overlay['gradient_enabled']) ? 'checked' : '' }}>
                                        <label class="form-check-label text-white small" for="gradientEnabledSwitch">Enable Gradient Overlay</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Tab 4: Typography --}}
                        <div class="tab-pane fade" id="tabTypography">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label text-secondary micro-text">Header & Title Font</label>
                                    <select id="titleFontInput" class="form-select form-select-sm bg-black text-white border-secondary">
                                        @php $titleF = $typography['title_font']['family'] ?? 'Bebas Neue'; @endphp
                                        <option value="Bebas Neue" {{ $titleF == 'Bebas Neue' ? 'selected' : '' }}>Bebas Neue</option>
                                        <option value="Orbitron" {{ $titleF == 'Orbitron' ? 'selected' : '' }}>Orbitron</option>
                                        <option value="Teko" {{ $titleF == 'Teko' ? 'selected' : '' }}>Teko</option>
                                        <option value="Roboto" {{ $titleF == 'Roboto' ? 'selected' : '' }}>Roboto</option>
                                        <option value="Montserrat" {{ $titleF == 'Montserrat' ? 'selected' : '' }}>Montserrat</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-secondary micro-text">Body & Details Font</label>
                                    <select id="bodyFontInput" class="form-select form-select-sm bg-black text-white border-secondary">
                                        @php $bodyF = $typography['body_font']['family'] ?? 'Orbitron'; @endphp
                                        <option value="Orbitron" {{ $bodyF == 'Orbitron' ? 'selected' : '' }}>Orbitron</option>
                                        <option value="Roboto" {{ $bodyF == 'Roboto' ? 'selected' : '' }}>Roboto</option>
                                        <option value="Inter" {{ $bodyF == 'Inter' ? 'selected' : '' }}>Inter</option>
                                        <option value="Poppins" {{ $bodyF == 'Poppins' ? 'selected' : '' }}>Poppins</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Existing Uploaded Assets Grid --}}
            <div class="card bg-dark border-secondary border-opacity-25 mb-4 shadow-sm">
                <div class="card-header bg-dark border-secondary border-opacity-25 py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 text-white fw-bold"><i class="bi bi-images text-info me-2"></i>Uploaded Assets ({{ $template->assets->count() }})</h6>
                    <button type="button" id="btnAddAssetRow" class="btn btn-outline-info btn-sm"><i class="bi bi-plus-lg me-1"></i> Upload Additional Asset</button>
                </div>
                <div class="card-body">
                    <div class="row g-3 mb-4">
                        @forelse($template->assets as $asset)
                        <div class="col-md-4" id="assetCard{{ $asset->id }}">
                            <div class="card bg-black border-secondary h-100 p-2 position-relative">
                                <div class="text-center p-2 rounded bg-dark mb-2" style="min-height:90px; display:flex; align-items:center; justify-content:center;">
                                    @if(str_contains($asset->mime_type, 'image'))
                                        <img src="{{ $asset->url }}" class="img-fluid rounded" style="max-height:80px; object-fit:contain;">
                                    @else
                                        <i class="bi bi-file-code fs-1 text-info"></i>
                                    @endif
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge bg-primary micro-text font-monospace">{{ $asset->asset_key }}</span>
                                        <div class="text-white small text-truncate" style="max-width:140px;">{{ $asset->file_name }}</div>
                                        <div class="text-secondary micro-text">{{ round($asset->file_size / 1024, 1) }} KB</div>
                                    </div>
                                    <button type="button" class="btn btn-outline-danger btn-sm btn-delete-existing-asset" data-id="{{ $asset->id }}"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="col-12 text-center text-secondary py-3">No assets uploaded yet</div>
                        @endforelse
                    </div>

                    <div id="newAssetsContainer"></div>
                </div>
            </div>

            {{-- JSON Configuration Editor --}}
            <div class="card bg-dark border-secondary border-opacity-25 shadow-sm">
                <div class="card-header bg-dark border-secondary border-opacity-25 py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 text-white fw-bold"><i class="bi bi-code-slash text-success me-2"></i>JSON Configuration</h6>
                    <button type="button" id="btnSyncJson" class="btn btn-outline-success btn-sm"><i class="bi bi-arrow-repeat me-1"></i> Format JSON</button>
                </div>
                <div class="card-body">
                    <input type="hidden" name="colors_config" id="hiddenColorsConfig" value="{{ json_encode($template->colors_config) }}">
                    <input type="hidden" name="layout_config" id="hiddenLayoutConfig" value="{{ json_encode($template->layout_config) }}">
                    <input type="hidden" name="typography_config" id="hiddenTypographyConfig" value="{{ json_encode($template->typography_config) }}">
                    <input type="hidden" name="animations_config" id="hiddenAnimationsConfig" value="{{ json_encode($template->animations_config ?? (object)[]) }}">

                    <textarea id="jsonEditorTextarea" class="form-control bg-black text-success border-secondary font-monospace" rows="14" style="font-size:12px;">{{ json_encode(['colors' => $template->colors_config, 'layout' => $template->layout_config, 'typography' => $template->typography_config, 'animations' => $template->animations_config ?? (object)[]], JSON_PRETTY_PRINT) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Right Column: Live Simulator Canvas & Metadata Inspector --}}
        <div class="col-lg-4">
            {{-- Live Simulator Preview --}}
            <div class="card bg-dark border-secondary border-opacity-25 shadow-sm sticky-top mb-4" style="top: 20px;">
                <div class="card-header bg-dark border-secondary border-opacity-25 py-3">
                    <h6 class="mb-0 text-white fw-bold"><i class="bi bi-device-ssd text-primary me-2"></i>Live Simulator Preview</h6>
                </div>
                <div class="card-body p-3">
                    <div id="simulatorCanvas" class="border border-secondary rounded p-3 text-center" style="background:#0D0E15; aspect-ratio: 1.0; display:flex; flex-direction:column; justify-between; transition: all 0.3s ease;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span id="simOrgName" class="badge bg-secondary micro-text">TOURNAX GAMING</span>
                            <span id="simTitle" class="fw-bold fs-6" style="color:#00FFCC; font-family:'Bebas Neue', sans-serif;">SLOT LIST</span>
                        </div>

                        <div class="flex-grow-1 d-flex flex-column justify-content-center gap-1 my-2">
                            <div class="sim-row p-1 rounded d-flex justify-content-between align-items-center" style="background:#161922; border: 1px solid #2A2F3D;">
                                <span id="simSlot1" class="badge bg-info text-dark">01</span>
                                <span id="simTeam1" class="text-white small fw-bold">GODLIKE ESPORTS</span>
                                <span class="badge bg-success rounded-circle" style="width:8px; height:8px; padding:0;"></span>
                            </div>
                            <div class="sim-row p-1 rounded d-flex justify-content-between align-items-center" style="background:#161922; border: 1px solid #2A2F3D;">
                                <span id="simSlot2" class="badge bg-info text-dark">02</span>
                                <span id="simTeam2" class="text-white small fw-bold">TEAM SOUL</span>
                                <span class="badge bg-success rounded-circle" style="width:8px; height:8px; padding:0;"></span>
                            </div>
                            <div class="sim-row p-1 rounded d-flex justify-content-between align-items-center" style="background:#161922; border: 1px solid #2A2F3D;">
                                <span id="simSlot3" class="badge bg-info text-dark">03</span>
                                <span class="text-secondary small">EMPTY SLOT</span>
                                <span class="badge bg-secondary rounded-circle" style="width:8px; height:8px; padding:0;"></span>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-2 micro-text text-secondary">
                            <span>@tournax_app</span>
                            <span id="simWatermark" class="fw-bold" style="color:#00FFCC;">POWERED BY TOURNAX</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Checksum & API URL --}}
            <div class="card bg-dark border-secondary border-opacity-25 shadow-sm mb-4">
                <div class="card-header bg-dark border-secondary border-opacity-25 py-3">
                    <h6 class="mb-0 text-white fw-bold"><i class="bi bi-shield-check text-success me-2"></i>Checksum & API URL</h6>
                </div>
                <div class="card-body">
                    <label class="form-label text-secondary micro-text">SHA-256 Checksum</label>
                    <input type="text" class="form-control form-control-sm bg-black text-info border-secondary font-monospace" value="{{ $template->checksum_sha256 }}" readonly>

                    <label class="form-label text-secondary micro-text mt-3">API Endpoint</label>
                    <input type="text" class="form-control form-control-sm bg-black text-warning border-secondary font-monospace" value="{{ url('/api/v1/widgets/templates/' . $template->slug) }}" readonly>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    let assetCount = 100;
    let isUpdatingFromJson = false;
    let isUpdatingFromVisual = false;

    function syncJsonToHiddenInputs() {
        try {
            const raw = $('#jsonEditorTextarea').val();
            const parsed = JSON.parse(raw);

            if (parsed.colors) $('#hiddenColorsConfig').val(JSON.stringify(parsed.colors));
            if (parsed.layout) $('#hiddenLayoutConfig').val(JSON.stringify(parsed.layout));
            if (parsed.typography) $('#hiddenTypographyConfig').val(JSON.stringify(parsed.typography));
            if (parsed.animations) $('#hiddenAnimationsConfig').val(JSON.stringify(parsed.animations));
            return parsed;
        } catch (e) {
            return null;
        }
    }

    function updateSimulatorCanvas(json) {
        if (!json) return;
        const colors = json.colors || {};
        const layout = json.layout || {};
        const typography = json.typography || {};

        $('#simulatorCanvas').css({
            'background-color': colors.background_color || '#0D0E15',
            'aspect-ratio': (layout.aspect_ratio || 1.0).toString()
        });

        $('.sim-row').css({
            'background-color': colors.card_background || '#161922',
            'border-color': colors.card_border_color || '#2A2F3D',
            'border-width': (layout.card_border_width || 1.0) + 'px',
            'border-radius': (layout.card_border_radius || 6.0) + 'px'
        });

        $('#simSlot1, #simSlot2, #simSlot3').css({
            'background-color': colors.slot_badge_color || colors.primary_color || '#00FFCC',
            'color': colors.slot_badge_text_color || '#000000'
        });

        $('#simTeam1, #simTeam2').css('color', colors.text_primary || '#FFFFFF');
        $('#simTitle, #simWatermark').css({
            'color': colors.primary_color || '#00FFCC',
            'font-family': (typography.title_font?.family || 'Bebas Neue') + ', sans-serif'
        });
    }

    function updateFromVisualControls() {
        if (isUpdatingFromJson) return;
        isUpdatingFromVisual = true;

        let json = syncJsonToHiddenInputs() || {};

        json.colors = {
            primary_color: $('#primaryColorInput').val(),
            secondary_color: $('#secondaryColorInput').val(),
            accent_color: $('#accentColorInput').val(),
            background_color: $('#bgColorInput').val(),
            card_background: $('#cardBgInput').val(),
            card_border_color: $('#cardBorderColorInput').val(),
            text_primary: $('#textPrimaryInput').val(),
            text_secondary: $('#textSecondaryInput').val(),
            slot_badge_color: $('#slotBadgeColorInput').val(),
            slot_badge_text_color: $('#slotBadgeTextColorInput').val()
        };

        json.layout = json.layout || {};
        json.layout.aspect_ratio = parseFloat($('#aspectRatioInput').val()) || 1.0;
        json.layout.card_height = parseInt($('#cardHeightInput').val()) || 38;
        json.layout.card_border_radius = parseFloat($('#cardRadiusInput').val()) || 6.0;
        json.layout.card_border_width = parseFloat($('#cardBorderWidthInput').val()) || 1.0;
        json.layout.header_height = parseInt($('#headerHeightInput').val()) || 70;
        json.layout.footer_height = parseInt($('#footerHeightInput').val()) || 30;
        json.layout.padding = {
            top: parseInt($('#paddingTopInput').val()) || 20,
            bottom: parseInt($('#paddingBottomInput').val()) || 20,
            left: parseInt($('#paddingLeftInput').val()) || 24,
            right: parseInt($('#paddingRightInput').val()) || 24
        };

        json.layout.blur_effect = {
            enabled: $('#blurEnabledSwitch').is(':checked'),
            sigma_x: parseFloat($('#blurSigmaXInput').val()) || 8.0,
            sigma_y: parseFloat($('#blurSigmaYInput').val()) || 8.0
        };

        const opacity = parseFloat($('#darkOpacityRange').val()) || 0.45;
        $('#darkOpacityValue').text(opacity.toFixed(2));
        json.layout.overlay = {
            dark_opacity: opacity,
            gradient_enabled: $('#gradientEnabledSwitch').is(':checked')
        };

        json.typography = {
            title_font: { type: "google_font", family: $('#titleFontInput').val() },
            body_font: { type: "google_font", family: $('#bodyFontInput').val() }
        };

        $('#jsonEditorTextarea').val(JSON.stringify(json, null, 2));
        syncJsonToHiddenInputs();
        updateSimulatorCanvas(json);

        isUpdatingFromVisual = false;
    }

    function updateVisualControlsFromJson() {
        if (isUpdatingFromVisual) return;
        isUpdatingFromJson = true;

        const parsed = syncJsonToHiddenInputs();
        if (parsed) {
            if (parsed.colors) {
                if (parsed.colors.primary_color) $('#primaryColorInput').val(parsed.colors.primary_color);
                if (parsed.colors.secondary_color) $('#secondaryColorInput').val(parsed.colors.secondary_color);
                if (parsed.colors.accent_color) $('#accentColorInput').val(parsed.colors.accent_color);
                if (parsed.colors.background_color) $('#bgColorInput').val(parsed.colors.background_color);
                if (parsed.colors.card_background) $('#cardBgInput').val(parsed.colors.card_background);
                if (parsed.colors.card_border_color) $('#cardBorderColorInput').val(parsed.colors.card_border_color);
                if (parsed.colors.text_primary) $('#textPrimaryInput').val(parsed.colors.text_primary);
                if (parsed.colors.text_secondary) $('#textSecondaryInput').val(parsed.colors.text_secondary);
                if (parsed.colors.slot_badge_color) $('#slotBadgeColorInput').val(parsed.colors.slot_badge_color);
                if (parsed.colors.slot_badge_text_color) $('#slotBadgeTextColorInput').val(parsed.colors.slot_badge_text_color);
            }

            if (parsed.layout) {
                if (parsed.layout.aspect_ratio !== undefined) $('#aspectRatioInput').val(parsed.layout.aspect_ratio);
                if (parsed.layout.card_height !== undefined) $('#cardHeightInput').val(parsed.layout.card_height);
                if (parsed.layout.card_border_radius !== undefined) $('#cardRadiusInput').val(parsed.layout.card_border_radius);
                if (parsed.layout.card_border_width !== undefined) $('#cardBorderWidthInput').val(parsed.layout.card_border_width);
                if (parsed.layout.header_height !== undefined) $('#headerHeightInput').val(parsed.layout.header_height);
                if (parsed.layout.footer_height !== undefined) $('#footerHeightInput').val(parsed.layout.footer_height);

                if (parsed.layout.padding) {
                    if (parsed.layout.padding.top !== undefined) $('#paddingTopInput').val(parsed.layout.padding.top);
                    if (parsed.layout.padding.bottom !== undefined) $('#paddingBottomInput').val(parsed.layout.padding.bottom);
                    if (parsed.layout.padding.left !== undefined) $('#paddingLeftInput').val(parsed.layout.padding.left);
                    if (parsed.layout.padding.right !== undefined) $('#paddingRightInput').val(parsed.layout.padding.right);
                }

                if (parsed.layout.blur_effect) {
                    $('#blurEnabledSwitch').prop('checked', !!parsed.layout.blur_effect.enabled);
                    if (parsed.layout.blur_effect.sigma_x !== undefined) $('#blurSigmaXInput').val(parsed.layout.blur_effect.sigma_x);
                    if (parsed.layout.blur_effect.sigma_y !== undefined) $('#blurSigmaYInput').val(parsed.layout.blur_effect.sigma_y);
                }

                if (parsed.layout.overlay) {
                    if (parsed.layout.overlay.dark_opacity !== undefined) {
                        $('#darkOpacityRange').val(parsed.layout.overlay.dark_opacity);
                        $('#darkOpacityValue').text(parseFloat(parsed.layout.overlay.dark_opacity).toFixed(2));
                    }
                    $('#gradientEnabledSwitch').prop('checked', !!parsed.layout.overlay.gradient_enabled);
                }
            }

            if (parsed.typography) {
                if (parsed.typography.title_font?.family) $('#titleFontInput').val(parsed.typography.title_font.family);
                if (parsed.typography.body_font?.family) $('#bodyFontInput').val(parsed.typography.body_font.family);
            }

            updateSimulatorCanvas(parsed);
        }

        isUpdatingFromJson = false;
    }

    // Event Listeners
    $('input[type="color"], input[type="number"], input[type="range"], select, input[type="checkbox"]').on('input change', updateFromVisualControls);
    $('#jsonEditorTextarea').on('input change', updateVisualControlsFromJson);

    $('#btnSyncJson').on('click', function() {
        try {
            const raw = $('#jsonEditorTextarea').val();
            const parsed = JSON.parse(raw);
            $('#jsonEditorTextarea').val(JSON.stringify(parsed, null, 2));
            updateVisualControlsFromJson();
        } catch (e) {
            alert('Invalid JSON syntax! Please check formatting.');
        }
    });

    $('#widgetEditForm').on('submit', function(e) {
        if (!syncJsonToHiddenInputs()) {
            alert('Invalid JSON in JSON Configuration editor! Please fix JSON syntax errors before saving.');
            e.preventDefault();
            return false;
        }
    });

    $('#btnAddAssetRow').on('click', function() {
        const html = `
            <div class="row g-2 mb-2 new-asset-row">
                <div class="col-md-4">
                    <input type="text" name="assets[${assetCount}][key]" class="form-control form-control-sm bg-black text-white border-secondary font-monospace" placeholder="Asset Key" required>
                </div>
                <div class="col-md-7">
                    <input type="file" name="assets[${assetCount}][file]" class="form-control form-control-sm bg-black text-white border-secondary" accept=".webp,.png,.jpg,.jpeg,.svg,.json,.gif" required>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-outline-danger btn-sm w-100 btn-remove-asset"><i class="bi bi-trash"></i></button>
                </div>
            </div>
        `;
        $('#newAssetsContainer').append(html);
        assetCount++;
    });

    $(document).on('click', '.btn-remove-asset', function() {
        $(this).closest('.new-asset-row').remove();
    });

    $(document).on('click', '.btn-delete-existing-asset', function() {
        const assetId = $(this).data('id');
        if (!confirm('Are you sure you want to delete this asset file?')) return;

        $.ajax({
            url: `/admin/widgets/assets/${assetId}`,
            type: 'DELETE',
            data: { _token: window.csrfToken },
            success: function() {
                $(`#assetCard${assetId}`).remove();
            }
        });
    });

    // Initialize Simulator Preview on load
    updateVisualControlsFromJson();
});
</script>
@endpush
