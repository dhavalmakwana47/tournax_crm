@extends('layouts.app')
@section('title', 'Edit Template')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <a href="{{ route('templates.index') }}">Templates</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Edit — {{ $template->name }}</span>
@endsection

@push('styles')
<style>
/* ── Layer Tabs ─────────────────────────────────────────── */
.layer-tabs-wrap { display:flex; gap:.35rem; flex-wrap:wrap; margin-bottom:.75rem; }
.layer-tab {
    padding:.3rem .75rem; border-radius:6px; font-size:.78rem; font-weight:600;
    border:1px solid var(--border); background:var(--surface-2);
    color:var(--text-muted); cursor:pointer; transition:all .15s; white-space:nowrap;
}
.layer-tab:hover  { border-color:var(--accent); color:var(--accent); }
.layer-tab.active { background:var(--accent); border-color:var(--accent); color:#fff; }

/* ── Field Rows ─────────────────────────────────────────── */
.field-row { display:flex; flex-direction:column; gap:.2rem; margin-bottom:.75rem; }
.field-label {
    font-size:.72rem; font-weight:600; color:var(--text-muted);
    text-transform:uppercase; letter-spacing:.5px;
    display:flex; align-items:center; gap:.4rem;
}
.field-type-badge {
    font-size:.62rem; font-weight:500; padding:.05rem .35rem;
    border-radius:4px; background:var(--surface-2); color:var(--text-muted);
    border:1px solid var(--border); text-transform:none; letter-spacing:0;
}
.field-input { width:100%; }
.color-wrap  { display:flex; gap:.5rem; align-items:center; }
.color-swatch { width:36px; height:36px; border-radius:6px; border:1px solid var(--border); cursor:pointer; flex-shrink:0; padding:2px; background:transparent; }

/* ── JSON Sync Panel ────────────────────────────────────── */
.json-sync-pre {
    background:var(--surface-2); border:1px solid var(--border); border-radius:8px;
    padding:.75rem 1rem; font-size:.72rem; font-family:'JetBrains Mono','Fira Code',monospace;
    color:var(--text-secondary); overflow:auto; max-height:260px; margin:0; white-space:pre;
}

/* ── Section Divider ────────────────────────────────────── */
.section-label {
    font-size:.68rem; font-weight:700; color:var(--text-muted);
    letter-spacing:1px; text-transform:uppercase;
    border-bottom:1px solid var(--border); padding-bottom:.4rem; margin-bottom:.85rem;
}

/* ── Nested Object Editor ───────────────────────────────── */
.nested-block {
    background:var(--surface-2); border:1px solid var(--border);
    border-radius:8px; padding:.65rem .85rem; margin-top:.25rem;
}
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center gap-2">
        <a href="{{ route('templates.index') }}" class="back-link"><i class="bi bi-arrow-left"></i></a>
        <div>
            <h1 class="page-title">Edit Template</h1>
            <p class="page-subtitle">Update details for <strong>{{ $template->name }}</strong></p>
        </div>
    </div>
    <div class="page-actions">
        <button onclick="submitForm()" class="btn btn-accent btn-sm" id="saveBtn">
            <i class="bi bi-check-lg me-1"></i> Save Changes
        </button>
    </div>
</div>

<div class="row g-3">

    {{-- ── Col 1: Template Meta ── --}}
    <div class="col-lg-3">
        <div class="card-dark p-4">
            <div class="section-label">Template</div>

            {{-- Thumbnail --}}
            <div class="mb-3 d-flex align-items-center gap-3">
                <div id="thumbPreview" style="width:52px;height:52px;border-radius:10px;background:var(--surface-2);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;">
                    @php $thumb = $thumbnailUrl ?? null; @endphp
                    @if($thumb)
                        <img src="{{ $thumb }}" style="width:100%;height:100%;object-fit:cover;">
                    @else
                        <i class="bi bi-image" style="font-size:1.3rem;color:var(--text-muted);"></i>
                    @endif
                </div>
                <div style="flex:1;">
                    <label class="form-label" style="font-size:.75rem;">Thumbnail URL</label>
                    <input type="url" id="thumbnailInput" class="form-control form-control-sm"
                           placeholder="https://…" value="{{ $thumb ?? '' }}">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label" style="font-size:.75rem;">Name <span style="color:#f87171;">*</span></label>
                <input type="text" id="nameInput" class="form-control form-control-sm"
                       value="{{ $template->name }}" required>
            </div>

            <div class="mb-3">
                <label class="form-label" style="font-size:.75rem;">Category Type</label>
                <select id="categoryTypeInput" class="form-control form-control-sm">
                    @foreach($categoryTypes as $type)
                        <option value="{{ $type->value }}"
                            {{ ($template->category_type?->value ?? $template->category_type) === $type->value ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $type->value)) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label" style="font-size:.75rem;">Width px</label>
                    <input type="number" id="widthInput" class="form-control form-control-sm"
                           value="{{ $template->width }}" min="1">
                </div>
                <div class="col-6">
                    <label class="form-label" style="font-size:.75rem;">Height px</label>
                    <input type="number" id="heightInput" class="form-control form-control-sm"
                           value="{{ $template->height }}" min="1">
                </div>
            </div>

            {{-- Canvas Spec section (auto-rendered) --}}
            <div id="canvasSpecSection" style="display:none;">
                <div class="section-label mt-3">Canvas Spec</div>
                <div id="canvasSpecFields"></div>
            </div>

            {{-- Stats --}}
            <div class="section-label mt-3">Info</div>
            <div style="font-size:.8rem;color:var(--text-muted);display:flex;flex-direction:column;gap:.4rem;">
                <div>Layers: <strong style="color:var(--text-primary);">{{ $template->layers_count }}</strong></div>
                <div>Created: <strong style="color:var(--text-primary);">{{ $template->created_at?->format('d M Y') }}</strong></div>
                <div>Updated: <strong style="color:var(--text-primary);">{{ $template->updated_at?->diffForHumans() }}</strong></div>
            </div>
        </div>
    </div>

    {{-- ── Col 2: Layer Editor ── --}}
    <div class="col-lg-5">
        <div class="card-dark p-4" style="min-height:500px;">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div class="section-label mb-0">Layers</div>
                <span id="layerCountBadge" class="badge badge-muted"></span>
            </div>

            <div id="noLayersMsg" style="display:none;font-size:.83rem;color:var(--text-muted);padding:1rem 0;">
                No layers found in JSON data.
            </div>

            <div class="layer-tabs-wrap" id="layerTabs"></div>
            <div id="layerPanels"></div>
        </div>
    </div>

    {{-- ── Col 3: Live JSON Preview ── --}}
    <div class="col-lg-4">
        <div class="card-dark p-4" style="position:sticky;top:80px;">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="section-label mb-0">Live JSON</div>
                <button onclick="copyJson()" id="copyBtn" class="btn btn-sm btn-muted" style="font-size:.72rem;padding:.2rem .55rem;">
                    <i class="bi bi-clipboard me-1"></i>Copy
                </button>
            </div>
            <pre id="jsonPreview" class="json-sync-pre"></pre>
            <div id="jsonError" style="display:none;font-size:.75rem;color:#f87171;margin-top:.4rem;"></div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
/* ═══════════════════════════════════════════════════════════
   State
═══════════════════════════════════════════════════════════ */
let JSON_DATA = @json($template->json_data ?? []);

/* ═══════════════════════════════════════════════════════════
   Helpers
═══════════════════════════════════════════════════════════ */
const esc = s => String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');

function guessType(key, val) {
    if (typeof val === 'boolean')                          return 'boolean';
    if (typeof val === 'number')                           return 'number';
    if (typeof val === 'object' && val !== null)           return 'object';
    if (val === null)                                      return 'null';
    if (typeof val === 'string') {
        if (/^#([0-9a-fA-F]{3,8})$/.test(val))            return 'color';
        if (/^\d+$/.test(val))                             return 'number-str';
        if (/^(true|false)$/i.test(val))                   return 'boolean-str';
        if (key.toLowerCase().includes('url') ||
            key.toLowerCase().includes('src') ||
            val.startsWith('http'))                        return 'url';
        if (val.length > 80)                               return 'textarea';
    }
    return 'text';
}

function syncPreview() {
    try {
        document.getElementById('jsonPreview').textContent = JSON.stringify(JSON_DATA, null, 2);
        document.getElementById('jsonError').style.display = 'none';
    } catch(e) {
        document.getElementById('jsonError').textContent = e.message;
        document.getElementById('jsonError').style.display = '';
    }
}

/* ═══════════════════════════════════════════════════════════
   Field Builder — renders one input for a primitive value
═══════════════════════════════════════════════════════════ */
function buildField(key, val, onChange) {
    const type  = guessType(key, val);
    const wrap  = document.createElement('div');
    wrap.className = 'field-row';

    const label = document.createElement('div');
    label.className = 'field-label';
    label.innerHTML = `${esc(key)} <span class="field-type-badge">${type}</span>`;
    wrap.appendChild(label);

    let input;

    if (type === 'boolean' || type === 'boolean-str') {
        input = document.createElement('div');
        input.style.cssText = 'display:flex;align-items:center;gap:.5rem;';
        const cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.checked = val === true || val === 'true';
        cb.style.cssText = 'accent-color:var(--accent);width:1rem;height:1rem;';
        cb.addEventListener('change', () => onChange(type === 'boolean' ? cb.checked : String(cb.checked)));
        const lbl = document.createElement('label');
        lbl.style.cssText = 'font-size:.82rem;color:var(--text-secondary);margin:0;';
        lbl.textContent = cb.checked ? 'true' : 'false';
        cb.addEventListener('change', () => lbl.textContent = cb.checked ? 'true' : 'false');
        input.appendChild(cb); input.appendChild(lbl);

    } else if (type === 'color') {
        input = document.createElement('div');
        input.className = 'color-wrap';
        const swatch = document.createElement('input');
        swatch.type = 'color';
        swatch.className = 'color-swatch';
        swatch.value = val.length === 7 ? val : '#000000';
        const text = document.createElement('input');
        text.type = 'text';
        text.className = 'form-control form-control-sm field-input';
        text.value = val;
        swatch.addEventListener('input', () => { text.value = swatch.value; onChange(swatch.value); });
        text.addEventListener('input', () => {
            if (/^#([0-9a-fA-F]{3,8})$/.test(text.value)) swatch.value = text.value.slice(0,7);
            onChange(text.value);
        });
        input.appendChild(swatch); input.appendChild(text);

    } else if (type === 'number' || type === 'number-str') {
        input = document.createElement('input');
        input.type = 'number';
        input.className = 'form-control form-control-sm field-input';
        input.value = val;
        input.addEventListener('input', () => onChange(type === 'number' ? Number(input.value) : input.value));

    } else if (type === 'url') {
        input = document.createElement('input');
        input.type = 'url';
        input.className = 'form-control form-control-sm field-input';
        input.value = val;
        input.addEventListener('input', () => onChange(input.value));

    } else if (type === 'textarea') {
        input = document.createElement('textarea');
        input.className = 'form-control form-control-sm field-input';
        input.rows = 2;
        input.value = val;
        input.addEventListener('input', () => onChange(input.value));

    } else if (type === 'object') {
        // Render nested object as indented sub-fields
        input = document.createElement('div');
        input.className = 'nested-block';
        const nested = val;
        Object.keys(nested).forEach(nk => {
            const nField = buildField(nk, nested[nk], newVal => {
                nested[nk] = newVal;
                onChange(nested);
            });
            input.appendChild(nField);
        });

    } else if (type === 'null') {
        input = document.createElement('input');
        input.type = 'text';
        input.className = 'form-control form-control-sm field-input';
        input.value = 'null';
        input.placeholder = 'null';
        input.addEventListener('input', () => onChange(input.value === 'null' ? null : input.value));

    } else {
        input = document.createElement('input');
        input.type = 'text';
        input.className = 'form-control form-control-sm field-input';
        input.value = val ?? '';
        input.addEventListener('input', () => onChange(input.value));
    }

    wrap.appendChild(input);
    return wrap;
}

/* ═══════════════════════════════════════════════════════════
   Layer Panel Builder
═══════════════════════════════════════════════════════════ */
const LAYER_ICONS = { text:'bi-fonts', image:'bi-image', shape:'bi-square', rectangle:'bi-square', circle:'bi-circle', slot:'bi-person-bounding-box', group:'bi-collection' };
const SKIP_KEYS   = new Set(['layers']); // nested layers rendered separately

function safeType(layer) {
    const raw = layer.type ?? layer.elementType ?? '';
    return String(raw).toLowerCase();
}

function buildLayerPanel(layer, layerIndex) {
    const panel = document.createElement('div');
    panel.dataset.layerPanel = layerIndex;
    panel.style.display = 'none';

    const type = safeType(layer);
    const icon = LAYER_ICONS[type] ?? 'bi-layers';

    // Header
    const header = document.createElement('div');
    header.style.cssText = 'display:flex;align-items:center;gap:.6rem;margin-bottom:1rem;';
    header.innerHTML = `
        <div style="width:32px;height:32px;border-radius:6px;background:var(--accent-soft);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="bi ${icon}" style="color:var(--accent);font-size:.9rem;"></i>
        </div>
        <div>
            <div style="font-weight:700;font-size:.88rem;">${esc(layer.name || layer.id || 'Layer ' + (layerIndex+1))}</div>
            <div style="font-size:.72rem;color:var(--text-muted);">${type || 'unknown'} &middot; index ${layerIndex}</div>
        </div>`;
    panel.appendChild(header);

    // Fields
    Object.keys(layer).forEach(key => {
        if (SKIP_KEYS.has(key)) return;

        const field = buildField(key, layer[key], newVal => {
            layer[key] = newVal;
            syncPreview();
        });
        panel.appendChild(field);
    });

    // Nested layers (e.g. group children)
    if (Array.isArray(layer.layers) && layer.layers.length) {
        const nestedLabel = document.createElement('div');
        nestedLabel.className = 'section-label mt-3';
        nestedLabel.textContent = `Child Layers (${layer.layers.length})`;
        panel.appendChild(nestedLabel);

        layer.layers.forEach((child, ci) => {
            const childWrap = document.createElement('div');
            childWrap.className = 'nested-block mb-2';
            const childTitle = document.createElement('div');
            childTitle.style.cssText = 'font-size:.75rem;font-weight:700;color:var(--text-muted);margin-bottom:.5rem;';
            childTitle.textContent = child.name || child.id || `Child ${ci + 1}`;
            childWrap.appendChild(childTitle);
            Object.keys(child).forEach(ck => {
                const cf = buildField(ck, child[ck], nv => { child[ck] = nv; syncPreview(); });
                childWrap.appendChild(cf);
            });
            panel.appendChild(childWrap);
        });
    }

    return panel;
}

/* ═══════════════════════════════════════════════════════════
   Canvas Spec Fields
═══════════════════════════════════════════════════════════ */
function buildCanvasSpec(spec) {
    if (!spec || typeof spec !== 'object') return;
    const section = document.getElementById('canvasSpecSection');
    const container = document.getElementById('canvasSpecFields');
    section.style.display = '';
    Object.keys(spec).forEach(key => {
        const field = buildField(key, spec[key], newVal => {
            spec[key] = newVal;
            syncPreview();
        });
        container.appendChild(field);
    });
}

/* ═══════════════════════════════════════════════════════════
   Boot — render tabs + panels
═══════════════════════════════════════════════════════════ */
document.addEventListener('DOMContentLoaded', () => {
    syncPreview();

    const layers = JSON_DATA?.layers;
    const tabsEl  = document.getElementById('layerTabs');
    const panelsEl = document.getElementById('layerPanels');

    if (!Array.isArray(layers) || !layers.length) {
        document.getElementById('noLayersMsg').style.display = '';
    } else {
        document.getElementById('layerCountBadge').textContent = layers.length;

        layers.forEach((layer, i) => {
            const type  = safeType(layer);
            const icon  = LAYER_ICONS[type] ?? 'bi-layers';
            const label = layer.name || layer.id || `Layer ${i + 1}`;

            // Tab
            const tab = document.createElement('button');
            tab.className = 'layer-tab' + (i === 0 ? ' active' : '');
            tab.type = 'button';
            tab.innerHTML = `<i class="bi ${icon} me-1"></i>${esc(label)}`;
            tab.addEventListener('click', () => {
                document.querySelectorAll('.layer-tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('[data-layer-panel]').forEach(p => p.style.display = 'none');
                tab.classList.add('active');
                panelsEl.querySelector(`[data-layer-panel="${i}"]`).style.display = '';
            });
            tabsEl.appendChild(tab);

            // Panel
            const panel = buildLayerPanel(layer, i);
            if (i === 0) panel.style.display = '';
            panelsEl.appendChild(panel);
        });
    }

    // Canvas spec
    const spec = JSON_DATA?.canvasSpec ?? JSON_DATA?.canvas_spec ?? null;
    buildCanvasSpec(spec);

    // Thumbnail live preview
    document.getElementById('thumbnailInput').addEventListener('input', function () {
        const p = document.getElementById('thumbPreview');
        p.innerHTML = this.value.trim()
            ? `<img src="${this.value.trim()}" style="width:100%;height:100%;object-fit:cover;" onerror="this.parentElement.innerHTML='<i class=\\'bi bi-exclamation-triangle\\' style=\\'font-size:1.2rem;color:#f87171;\\'></i>'">`
            : `<i class="bi bi-image" style="font-size:1.3rem;color:var(--text-muted);"></i>`;
    });
});

/* ═══════════════════════════════════════════════════════════
   Copy JSON
═══════════════════════════════════════════════════════════ */
function copyJson() {
    navigator.clipboard.writeText(JSON.stringify(JSON_DATA, null, 2)).then(() => {
        const btn = document.getElementById('copyBtn');
        btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Copied!';
        setTimeout(() => btn.innerHTML = '<i class="bi bi-clipboard me-1"></i>Copy', 1800);
    });
}

/* ═══════════════════════════════════════════════════════════
   Submit
═══════════════════════════════════════════════════════════ */
async function submitForm() {
    const btn = document.getElementById('saveBtn');
    btn.disabled = true; btn.textContent = 'Saving…';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const res = await fetch('{{ route('templates.update', $template) }}', {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({
            name:          document.getElementById('nameInput').value,
            category_type: document.getElementById('categoryTypeInput').value,
            thumbnail:     document.getElementById('thumbnailInput').value || null,
            width:         parseInt(document.getElementById('widthInput').value) || null,
            height:        parseInt(document.getElementById('heightInput').value) || null,
            json_data:     JSON_DATA,
        }),
    });

    const json = await res.json();
    if (res.ok) {
        window.location.href = '{{ route('templates.show', $template) }}';
    } else {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Save Changes';
        alert(Object.values(json.errors ?? { m: json.message }).flat().join('\n'));
    }
}
</script>
@endpush
