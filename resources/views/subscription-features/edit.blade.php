@extends('layouts.app')
@section('title', 'Edit Subscription Feature')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <a href="{{ url('/subscription-features') }}">Subscription Features</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Edit — {{ $feature->name }}</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center gap-2">
        <a href="{{ url('/subscription-features') }}" class="back-link"><i class="bi bi-arrow-left"></i></a>
        <div>
            <h1 class="page-title">Edit Feature — <span style="color:var(--accent);">{{ $feature->name }}</span></h1>
            <p class="page-subtitle">Update subscription feature details</p>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <form id="featureForm" data-id="{{ $feature->id }}">
            <div class="card-dark p-4">
                <div class="mb-3">
                    <label class="form-label">Feature Name <span style="color:#f87171;">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ $feature->name }}" required>
                </div>
                <div class="mb-4">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3">{{ $feature->description }}</textarea>
                </div>
                <button type="submit" class="btn btn-accent w-100">
                    <i class="bi bi-check-lg me-1"></i> Save Changes
                </button>
                <a href="{{ url('/subscription-features') }}" class="btn btn-muted w-100 mt-2">Cancel</a>

                <hr style="border-color:var(--border);margin:1rem 0;">
                <button type="button" id="deleteBtn" class="btn btn-danger-soft w-100">
                    <i class="bi bi-trash me-1"></i> Delete Feature
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const featureId = document.getElementById('featureForm').dataset.id;
const headers   = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

document.getElementById('featureForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = this.querySelector('[type=submit]');
    btn.disabled = true; btn.textContent = 'Saving…';

    const res = await fetch(`/api/v1/subscription-features/${featureId}`, {
        method: 'PUT', headers,
        body: JSON.stringify({ name: this.name.value, description: this.description.value || null }),
    });
    const json = await res.json();
    if (res.ok) window.location.href = '/subscription-features';
    else {
        btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Save Changes';
        alert(Object.values(json.errors ?? { m: json.message }).flat().join('\n'));
    }
});

document.getElementById('deleteBtn').addEventListener('click', async function() {
    if (!confirm('Delete feature "{{ $feature->name }}"? This cannot be undone.')) return;
    const res = await fetch(`/api/v1/subscription-features/${featureId}`, {
        method: 'DELETE', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });
    if (res.ok) window.location.href = '/subscription-features';
    else { const j = await res.json(); alert(j.message); }
});
</script>
@endpush
