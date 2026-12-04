@extends('layouts.app')
@section('title', 'Create Subscription Feature')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <a href="{{ url('/subscription-features') }}">Subscription Features</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Create Feature</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center gap-2">
        <a href="{{ url('/subscription-features') }}" class="back-link"><i class="bi bi-arrow-left"></i></a>
        <div>
            <h1 class="page-title">Create Subscription Feature</h1>
            <p class="page-subtitle">Define a new feature for subscription plans</p>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <form id="featureForm" action="{{ url('/subscription-features') }}">
            <div class="card-dark p-4">
                <div class="mb-3">
                    <label class="form-label">Feature Name <span style="color:#f87171;">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Advanced Analytics" required>
                </div>
                <div class="mb-4">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Brief description of this feature…"></textarea>
                </div>
                <button type="submit" class="btn btn-accent w-100">
                    <i class="bi bi-check-lg me-1"></i> Create Feature
                </button>
                <a href="{{ url('/subscription-features') }}" class="btn btn-muted w-100 mt-2">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('featureForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = this.querySelector('[type=submit]');
    btn.disabled = true; btn.textContent = 'Creating…';

    const res = await fetch(this.action, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
        },
        body: JSON.stringify({ name: this.name.value, description: this.description.value || null }),
    });
    const json = await res.json();
    if (res.ok) window.location.href = '/subscription-features';
    else {
        btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Create Feature';
        alert(Object.values(json.errors ?? { m: json.message }).flat().join('\n'));
    }
});
</script>
@endpush
