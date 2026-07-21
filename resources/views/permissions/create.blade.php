@extends('layouts.app')
@section('title', 'Create Permission')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <a href="{{ url('/permissions') }}">Permissions</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Create Permission</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center gap-2">
        <a href="{{ url('/permissions') }}" class="back-link"><i class="bi bi-arrow-left"></i></a>
        <div>
            <h1 class="page-title">Create Permission</h1>
            <p class="page-subtitle">Format: <code style="color:var(--accent);font-size:.8rem;">module.action</code> — e.g. users.view</p>
        </div>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="card-dark p-4">
            <form id="permForm" action="{{ url('/permissions') }}">
                <div class="mb-3">
                    <label class="form-label">Module</label>
                    <select id="moduleSelect" class="form-select">
                        <option value="">— select or type a custom module —</option>
                        @foreach($modules as $mod)
                        <option value="{{ $mod }}">{{ $mod }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Action</label>
                    <select id="actionSelect" class="form-select">
                        <option value="view">view</option>
                        <option value="create">create</option>
                        <option value="edit">edit</option>
                        <option value="delete">delete</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label">Preview</label>
                    <input type="text" id="namePreview" name="name" readonly class="form-control"
                        placeholder="module.action"
                        style="font-family:monospace;color:var(--accent);border-color:rgba(249,115,22,.3);">
                    <div class="form-text">This is the permission string that will be stored.</div>
                </div>

                <div class="d-flex gap-2">
                    <a href="{{ url('/permissions') }}" class="btn btn-muted w-50">Cancel</a>
                    <button type="submit" class="btn btn-accent w-50">
                        <i class="bi bi-check-lg me-1"></i> Create
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function updatePreview() {
    const mod    = document.getElementById('moduleSelect').value;
    const action = document.getElementById('actionSelect').value;
    document.getElementById('namePreview').value = mod && action ? `${mod}.${action}` : '';
}
document.getElementById('moduleSelect').addEventListener('change', updatePreview);
document.getElementById('actionSelect').addEventListener('change', updatePreview);
updatePreview();

document.getElementById('permForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const name = document.getElementById('namePreview').value;
    if (!name) { alert('Please select a module and action first.'); return; }
    const btn = this.querySelector('[type=submit]');
    btn.disabled = true; btn.textContent = 'Creating…';
    const res = await fetch(this.action, {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json', 
            'Accept': 'application/json', 
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ name }),
    });
    const json = await res.json();
    if (res.ok) window.location.href = '/permissions';
    else {
        btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Create';
        alert(Object.values(json.errors ?? { m: json.message }).flat().join('\n'));
    }
});
</script>
@endpush
