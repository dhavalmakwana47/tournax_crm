@extends('layouts.app')
@section('title', 'Create Template')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <a href="{{ url('/templates') }}">Templates</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Create Template</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center gap-2">
        <a href="{{ url('/templates') }}" class="back-link"><i class="bi bi-arrow-left"></i></a>
        <div>
            <h1 class="page-title">Create Template</h1>
            <p class="page-subtitle">Add a new graphic template</p>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <form id="templateForm" action="{{ route('templates.store') }}">
        <div class="card-dark p-4">

            {{-- Thumbnail Preview --}}
            <div class="mb-4 d-flex align-items-center gap-3">
                <div id="thumbPreview" style="width:56px;height:56px;border-radius:10px;background:var(--surface-2);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;">
                    <i class="bi bi-image" style="font-size:1.5rem;color:var(--text-muted);"></i>
                </div>
                <div style="flex:1;">
                    <label class="form-label">Thumbnail URL</label>
                    <input type="url" name="thumbnail" id="thumbnailInput" class="form-control" placeholder="https://…/thumbnail.png">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Name <span style="color:#f87171;">*</span></label>
                <input type="text" name="name" id="nameInput" class="form-control" placeholder="e.g. PUBG Slot List" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Category Type <span style="color:#f87171;">*</span></label>
                <select name="category_type" id="categoryTypeInput" class="form-control" required>
                    @foreach($categoryTypes as $type)
                        <option value="{{ $type->value }}">{{ ucwords(str_replace('_', ' ', $type->value)) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label">Width (px)</label>
                    <input type="number" name="width" id="widthInput" class="form-control" placeholder="1080" min="1">
                </div>
                <div class="col-6">
                    <label class="form-label">Height (px)</label>
                    <input type="number" name="height" id="heightInput" class="form-control" placeholder="1920" min="1">
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">JSON Data <span style="color:#f87171;">*</span></label>
                <textarea name="json_data" id="jsonDataInput" class="form-control" rows="6" placeholder='{"layers": [], "canvasSpec": {"width": 1080, "height": 1920}}' required></textarea>
                <div class="form-text">Paste the template JSON. Width, height and layers count will be auto-extracted if not set above.</div>
            </div>

            <button type="submit" class="btn btn-accent w-100">
                <i class="bi bi-check-lg me-1"></i> Create Template
            </button>
            <a href="{{ url('/templates') }}" class="btn btn-muted w-100 mt-2">Cancel</a>
        </div>
        </form>
    </div>

    {{-- Info Panel --}}
    <div class="col-lg-6">
        <div class="card-dark p-4">
            <div class="module-header mb-3">
                <span style="font-size:.7rem;font-weight:700;color:var(--text-muted);letter-spacing:1px;text-transform:uppercase;">Info</span>
            </div>
            <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.75rem;">
                <li style="font-size:.84rem;color:var(--text-secondary);display:flex;gap:.6rem;">
                    <i class="bi bi-info-circle" style="color:var(--accent);margin-top:2px;flex-shrink:0;"></i>
                    <span>Templates define the graphic layout used to generate tournament visuals.</span>
                </li>
                <li style="font-size:.84rem;color:var(--text-secondary);display:flex;gap:.6rem;">
                    <i class="bi bi-grid" style="color:var(--accent);margin-top:2px;flex-shrink:0;"></i>
                    <span><strong>Slot List</strong> templates are used for team/player slot displays.</span>
                </li>
                <li style="font-size:.84rem;color:var(--text-secondary);display:flex;gap:.6rem;">
                    <i class="bi bi-bar-chart" style="color:var(--accent);margin-top:2px;flex-shrink:0;"></i>
                    <span><strong>Leaderboard</strong> templates are used for standings and results.</span>
                </li>
                <li style="font-size:.84rem;color:var(--text-secondary);display:flex;gap:.6rem;">
                    <i class="bi bi-braces" style="color:var(--accent);margin-top:2px;flex-shrink:0;"></i>
                    <span>Width, height and layer count are auto-extracted from the JSON if not provided.</span>
                </li>
            </ul>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Live thumbnail preview
document.getElementById('thumbnailInput').addEventListener('input', function () {
    const preview = document.getElementById('thumbPreview');
    if (this.value.trim()) {
        preview.innerHTML = `<img src="${this.value.trim()}" style="width:100%;height:100%;object-fit:cover;" onerror="this.parentElement.innerHTML='<i class=\\'bi bi-exclamation-triangle\\' style=\\'font-size:1.2rem;color:#f87171;\\'></i>'">`;
    } else {
        preview.innerHTML = `<i class="bi bi-image" style="font-size:1.5rem;color:var(--text-muted);"></i>`;
    }
});

// Auto-fill width/height from JSON
document.getElementById('jsonDataInput').addEventListener('blur', function () {
    try {
        const json = JSON.parse(this.value);
        const w = json?.canvasSpec?.width;
        const h = json?.canvasSpec?.height;
        if (w && !document.getElementById('widthInput').value)  document.getElementById('widthInput').value  = w;
        if (h && !document.getElementById('heightInput').value) document.getElementById('heightInput').value = h;
    } catch (_) {}
});

document.getElementById('templateForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    const btn = this.querySelector('[type=submit]');
    btn.disabled = true; btn.textContent = 'Creating…';

    let jsonData;
    try {
        jsonData = JSON.parse(document.getElementById('jsonDataInput').value);
    } catch (_) {
        alert('Invalid JSON data.');
        btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Create Template';
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const res = await fetch(this.action, {
        method: 'POST',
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
            width:         document.getElementById('widthInput').value   ? parseInt(document.getElementById('widthInput').value)  : null,
            height:        document.getElementById('heightInput').value  ? parseInt(document.getElementById('heightInput').value) : null,
            json_data:     jsonData,
        }),
    });
    const json = await res.json();
    if (res.ok) window.location.href = '/templates';
    else {
        btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Create Template';
        alert(Object.values(json.errors ?? { m: json.message }).flat().join('\n'));
    }
});
</script>
@endpush
