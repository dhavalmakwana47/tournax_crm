@extends('layouts.app')

@section('title', 'Create Widget Template')

@section('breadcrumb')
<a href="{{ url('/dashboard') }}">Home</a>
<span class="divider">/</span>
<a href="{{ route('admin.widgets.index') }}">Widgets</a>
<span class="divider">/</span>
<span>Create Widget</span>
@endsection

@section('content')
<form action="{{ route('admin.widgets.store') }}" method="POST" enctype="multipart/form-data" id="widgetForm">
    @csrf

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold text-white"><i class="bi bi-plus-circle text-primary me-2"></i>Create Widget Template</h4>
            <p class="text-secondary small mb-0">Configure design tokens, upload assets, and publish dynamic layouts to Flutter mobile app</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.widgets.index') }}" class="btn btn-outline-secondary btn-sm px-3">Cancel</a>
            <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold"><i class="bi bi-check-lg me-1"></i> Save & Publish Widget</button>
        </div>
    </div>

    <div class="row g-4">
        {{-- Left Column: Configurator Form --}}
        <div class="col-lg-8">
            {{-- Section 1: Basic Information --}}
            <div class="card bg-dark border-secondary border-opacity-25 mb-4 shadow-sm">
                <div class="card-header bg-dark border-secondary border-opacity-25 py-3">
                    <h6 class="mb-0 text-white fw-bold"><i class="bi bi-info-circle text-primary me-2"></i>1. Basic Metadata</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-semibold">Widget Name *</label>
                            <input type="text" name="name" id="widgetName" class="form-control bg-black text-white border-secondary" placeholder="e.g. Modern Neon Slot List" required value="{{ old('name') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-semibold">Slug (API Identifier) *</label>
                            <input type="text" name="slug" id="widgetSlug" class="form-control bg-black text-white border-secondary font-monospace" placeholder="modern_neon_slot" required value="{{ old('slug') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-semibold">Widget Type *</label>
                            <select name="widget_type_id" class="form-select bg-black text-white border-secondary" required>
                                @foreach($types as $type)
                                    <option value="{{ $type->id }}">{{ $type->name }} ({{ $type->slug }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-semibold">Category</label>
                            <select name="widget_category_id" class="form-select bg-black text-white border-secondary">
                                <option value="">None / General</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-semibold">Version *</label>
                            <input type="text" name="version" class="form-control bg-black text-white border-secondary font-monospace" value="{{ old('version', '1.0.0') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-semibold">Publication Status *</label>
                            <select name="status" class="form-select bg-black text-white border-secondary" required>
                                <option value="published">Published</option>
                                <option value="draft">Draft</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-semibold">Access Tier</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="is_premium" value="1" id="isPremiumSwitch">
                                <label class="form-check-label text-white small" for="isPremiumSwitch">Require PRO Subscription</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-semibold">Min App Version</label>
                            <input type="text" name="min_app_version" class="form-control bg-black text-white border-secondary font-monospace" value="1.0.0">
                        </div>
                        <div class="col-12">
                            <label class="form-label text-secondary small fw-semibold">Description</label>
                            <textarea name="description" class="form-control bg-black text-white border-secondary" rows="2" placeholder="Brief design summary for organizers..."></textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 2: Visual Token Configurator Tabs --}}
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
                                    <input type="color" id="primaryColorInput" class="form-control form-control-color bg-black border-secondary w-100" value="#00FFCC">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Secondary Accent</label>
                                    <input type="color" id="secondaryColorInput" class="form-control form-control-color bg-black border-secondary w-100" value="#FF0055">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Accent Highlight</label>
                                    <input type="color" id="accentColorInput" class="form-control form-control-color bg-black border-secondary w-100" value="#FFE600">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Canvas Background</label>
                                    <input type="color" id="bgColorInput" class="form-control form-control-color bg-black border-secondary w-100" value="#0D0E15">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Card Row Background</label>
                                    <input type="color" id="cardBgInput" class="form-control form-control-color bg-black border-secondary w-100" value="#161922">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Card Border Color</label>
                                    <input type="color" id="cardBorderColorInput" class="form-control form-control-color bg-black border-secondary w-100" value="#2A2F3D">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Text Primary</label>
                                    <input type="color" id="textPrimaryInput" class="form-control form-control-color bg-black border-secondary w-100" value="#FFFFFF">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Text Secondary</label>
                                    <input type="color" id="textSecondaryInput" class="form-control form-control-color bg-black border-secondary w-100" value="#8A94A6">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Slot Badge Color</label>
                                    <input type="color" id="slotBadgeColorInput" class="form-control form-control-color bg-black border-secondary w-100" value="#00FFCC">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Badge Text Color</label>
                                    <input type="color" id="slotBadgeTextColorInput" class="form-control form-control-color bg-black border-secondary w-100" value="#000000">
                                </div>
                            </div>
                        </div>

                        {{-- Tab 2: Layout & Geometry --}}
                        <div class="tab-pane fade" id="tabLayout">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Aspect Ratio</label>
                                    <input type="number" step="0.1" id="aspectRatioInput" class="form-control form-control-sm bg-black text-white border-secondary" value="1.0">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Card Height (px)</label>
                                    <input type="number" id="cardHeightInput" class="form-control form-control-sm bg-black text-white border-secondary" value="38">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Card Border Radius (px)</label>
                                    <input type="number" step="0.5" id="cardRadiusInput" class="form-control form-control-sm bg-black text-white border-secondary" value="6.0">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Card Border Width (px)</label>
                                    <input type="number" step="0.5" id="cardBorderWidthInput" class="form-control form-control-sm bg-black text-white border-secondary" value="1.0">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Header Height (px)</label>
                                    <input type="number" id="headerHeightInput" class="form-control form-control-sm bg-black text-white border-secondary" value="70">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Footer Height (px)</label>
                                    <input type="number" id="footerHeightInput" class="form-control form-control-sm bg-black text-white border-secondary" value="30">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Padding Top / Bottom</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" id="paddingTopInput" class="form-control bg-black text-white border-secondary" value="20" placeholder="Top">
                                        <input type="number" id="paddingBottomInput" class="form-control bg-black text-white border-secondary" value="20" placeholder="Bottom">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label text-secondary micro-text">Padding Left / Right</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" id="paddingLeftInput" class="form-control bg-black text-white border-secondary" value="24" placeholder="Left">
                                        <input type="number" id="paddingRightInput" class="form-control bg-black text-white border-secondary" value="24" placeholder="Right">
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
                                        <input class="form-check-input" type="checkbox" id="blurEnabledSwitch" checked>
                                        <label class="form-check-label text-white small" for="blurEnabledSwitch">Enable Blur Effect</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label text-secondary micro-text">Blur Sigma X</label>
                                    <input type="number" step="0.5" id="blurSigmaXInput" class="form-control form-control-sm bg-black text-white border-secondary" value="8.0">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label text-secondary micro-text">Blur Sigma Y</label>
                                    <input type="number" step="0.5" id="blurSigmaYInput" class="form-control form-control-sm bg-black text-white border-secondary" value="8.0">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-secondary micro-text d-flex justify-content-between">
                                        <span>Dark Overlay Opacity</span>
                                        <span id="darkOpacityValue" class="text-info fw-bold">0.45</span>
                                    </label>
                                    <input type="range" class="form-range" id="darkOpacityRange" min="0" max="1" step="0.05" value="0.45">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-secondary micro-text">Gradient Overlay</label>
                                    <div class="form-check form-switch mt-1">
                                        <input class="form-check-input" type="checkbox" id="gradientEnabledSwitch" checked>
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
                                        <option value="Bebas Neue">Bebas Neue</option>
                                        <option value="Orbitron">Orbitron</option>
                                        <option value="Teko">Teko</option>
                                        <option value="Roboto">Roboto</option>
                                        <option value="Montserrat">Montserrat</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-secondary micro-text">Body & Details Font</label>
                                    <select id="bodyFontInput" class="form-select form-select-sm bg-black text-white border-secondary">
                                        <option value="Orbitron">Orbitron</option>
                                        <option value="Roboto">Roboto</option>
                                        <option value="Inter">Inter</option>
                                        <option value="Poppins">Poppins</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 3: Asset Upload Manager --}}
            <div class="card bg-dark border-secondary border-opacity-25 mb-4 shadow-sm">
                <div class="card-header bg-dark border-secondary border-opacity-25 py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 text-white fw-bold"><i class="bi bi-cloud-upload text-info me-2"></i>3. Upload Assets (Images, SVGs, Lottie JSON)</h6>
                    <button type="button" id="btnAddAssetRow" class="btn btn-outline-info btn-sm"><i class="bi bi-plus-lg me-1"></i> Add File</button>
                </div>
                <div class="card-body">
                    <div id="assetsContainer">
                        <div class="row g-2 mb-2 asset-row">
                            <div class="col-md-4">
                                <input type="text" name="assets[0][key]" class="form-control form-control-sm bg-black text-white border-secondary font-monospace" value="background" placeholder="Asset Key (e.g. background)" required>
                            </div>
                            <div class="col-md-7">
                                <input type="file" name="assets[0][file]" class="form-control form-control-sm bg-black text-white border-secondary" accept=".webp,.png,.jpg,.jpeg,.svg,.json,.gif" required>
                            </div>
                            <div class="col-md-1">
                                <button type="button" class="btn btn-outline-danger btn-sm w-100 btn-remove-asset"><i class="bi bi-trash"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 4: Live JSON Config Editor --}}
            <div class="card bg-dark border-secondary border-opacity-25 shadow-sm">
                <div class="card-header bg-dark border-secondary border-opacity-25 py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 text-white fw-bold"><i class="bi bi-code-slash text-success me-2"></i>4. Dynamic JSON Configuration (Colors & Layout)</h6>
                    <button type="button" id="btnSyncJson" class="btn btn-outline-success btn-sm"><i class="bi bi-arrow-repeat me-1"></i> Format JSON</button>
                </div>
                <div class="card-body">
                    <input type="hidden" name="colors_config" id="hiddenColorsConfig">
                    <input type="hidden" name="layout_config" id="hiddenLayoutConfig">
                    <input type="hidden" name="typography_config" id="hiddenTypographyConfig">
                    <input type="hidden" name="animations_config" id="hiddenAnimationsConfig">

                    <textarea id="jsonEditorTextarea" class="form-control bg-black text-success border-secondary font-monospace" rows="14" style="font-size:12px;"></textarea>
                </div>
            </div>
        </div>

        {{-- Right Column: Live Simulator Canvas --}}
        <div class="col-lg-4">
            <div class="card bg-dark border-secondary border-opacity-25 shadow-sm sticky-top" style="top: 20px;">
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
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    let assetCount = 1;
    let isUpdatingFromJson = false;
    let isUpdatingFromVisual = false;

    let defaultFullJson = {
        colors: {
            primary_color: "#00FFCC",
            secondary_color: "#FF0055",
            accent_color: "#FFE600",
            background_color: "#0D0E15",
            card_background: "#161922",
            card_border_color: "#2A2F3D",
            text_primary: "#FFFFFF",
            text_secondary: "#8A94A6",
            slot_badge_color: "#00FFCC",
            slot_badge_text_color: "#000000"
        },
        layout: {
            aspect_ratio: 1.0,
            columns_rule: {
                up_to_16_slots: 2,
                up_to_24_slots: 2,
                up_to_32_slots: 3
            },
            card_height: 38,
            card_border_radius: 6.0,
            card_border_width: 1.0,
            header_height: 70,
            footer_height: 30,
            padding: { top: 20, bottom: 20, left: 24, right: 24 },
            blur_effect: { enabled: true, sigma_x: 8.0, sigma_y: 8.0 },
            overlay: { dark_opacity: 0.45, gradient_enabled: true }
        },
        typography: {
            title_font: { type: "google_font", family: "Bebas Neue" },
            body_font: { type: "google_font", family: "Orbitron" }
        },
        animations: {}
    };

    $('#jsonEditorTextarea').val(JSON.stringify(defaultFullJson, null, 2));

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

        let json = syncJsonToHiddenInputs() || defaultFullJson;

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

    // Auto-generate slug from widget name
    $('#widgetName').on('input', function() {
        const val = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
        $('#widgetSlug').val(val);
    });

    // Add Asset Upload Row
    $('#btnAddAssetRow').on('click', function() {
        const html = `
            <div class="row g-2 mb-2 asset-row">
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
        $('#assetsContainer').append(html);
        assetCount++;
    });

    $(document).on('click', '.btn-remove-asset', function() {
        $(this).closest('.asset-row').remove();
    });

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

    $('#widgetForm').on('submit', function(e) {
        if (!syncJsonToHiddenInputs()) {
            alert('Invalid JSON in JSON Configuration editor! Please fix syntax errors before submitting.');
            e.preventDefault();
            return false;
        }
    });

    updateFromVisualControls();
});
</script>
@endpush
