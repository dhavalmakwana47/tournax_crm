@extends('layouts.app')
@section('title', 'Create Game')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <a href="{{ url('/games') }}">Games</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Create Game</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center gap-2">
        <a href="{{ url('/games') }}" class="back-link"><i class="bi bi-arrow-left"></i></a>
        <div>
            <h1 class="page-title">Create Game</h1>
            <p class="page-subtitle">Add a new game to the master list</p>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <form id="gameForm" action="{{ url('/api/v1/games') }}">
        <div class="card-dark p-3 p-sm-4">

            {{-- Icon Preview --}}
            <div class="mb-4 d-flex align-items-center gap-3">
                <div id="iconPreview" style="width:56px;height:56px;border-radius:10px;background:var(--surface-2);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;">
                    <i class="bi bi-controller" style="font-size:1.5rem;color:var(--text-muted);"></i>
                </div>
                <div style="flex:1;min-width:0;">
                    <label class="form-label">Icon URL</label>
                    <input type="url" name="icon_url" id="iconUrlInput" class="form-control" placeholder="https://…/icon.png">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Game Name <span style="color:#f87171;">*</span></label>
                <input type="text" name="name" id="nameInput" class="form-control" placeholder="e.g. PUBG Mobile" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Slug <span style="color:#f87171;">*</span></label>
                <input type="text" name="slug" id="slugInput" class="form-control" placeholder="e.g. pubg-mobile" required>
                <div class="form-text">Auto-generated from name. Must be unique.</div>
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Short description of the game…"></textarea>
            </div>

            <div class="mb-4 d-flex align-items-center gap-2">
                <input type="checkbox" id="isActive" name="is_active" checked style="accent-color:var(--accent);width:1rem;height:1rem;">
                <label for="isActive" class="form-label mb-0">Active</label>
            </div>

            <button type="submit" class="btn btn-accent w-100">
                <i class="bi bi-check-lg me-1"></i> Create Game
            </button>
            <a href="{{ url('/games') }}" class="btn btn-muted w-100 mt-2">Cancel</a>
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
                    <span>Games are the master list referenced by tournaments, teams, and players.</span>
                </li>
                <li style="font-size:.84rem;color:var(--text-secondary);display:flex;gap:.6rem;">
                    <i class="bi bi-link-45deg" style="color:var(--accent);margin-top:2px;flex-shrink:0;"></i>
                    <span>The slug is used as a URL-friendly identifier and must be unique.</span>
                </li>
                <li style="font-size:.84rem;color:var(--text-secondary);display:flex;gap:.6rem;">
                    <i class="bi bi-eye-slash" style="color:var(--accent);margin-top:2px;flex-shrink:0;"></i>
                    <span>Inactive games are hidden from player and organizer selections.</span>
                </li>
                <li style="font-size:.84rem;color:var(--text-secondary);display:flex;gap:.6rem;">
                    <i class="bi bi-trash" style="color:var(--accent);margin-top:2px;flex-shrink:0;"></i>
                    <span>Games with linked tournaments, teams, or players cannot be deleted.</span>
                </li>
            </ul>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Auto-generate slug from name
document.getElementById('nameInput').addEventListener('input', function () {
    document.getElementById('slugInput').value = this.value
        .toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
});

// Live icon preview
document.getElementById('iconUrlInput').addEventListener('input', function () {
    const preview = document.getElementById('iconPreview');
    if (this.value.trim()) {
        preview.innerHTML = `<img src="${this.value.trim()}" style="width:100%;height:100%;object-fit:cover;" onerror="this.parentElement.innerHTML='<i class=\\'bi bi-exclamation-triangle\\' style=\\'font-size:1.2rem;color:#f87171;\\'></i>'">`;
    } else {
        preview.innerHTML = `<i class="bi bi-controller" style="font-size:1.5rem;color:var(--text-muted);"></i>`;
    }
});

document.getElementById('gameForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    const btn = this.querySelector('[type=submit]');
    btn.disabled = true; btn.textContent = 'Creating…';

    const res = await fetch(this.action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({
            name:        document.getElementById('nameInput').value,
            slug:        document.getElementById('slugInput').value,
            icon_url:    document.getElementById('iconUrlInput').value || null,
            description: this.description.value || null,
            is_active:   document.getElementById('isActive').checked,
        }),
    });
    const json = await res.json();
    if (res.ok) window.location.href = '/games';
    else {
        btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Create Game';
        alert(Object.values(json.errors ?? { m: json.message }).flat().join('\n'));
    }
});
</script>
@endpush
