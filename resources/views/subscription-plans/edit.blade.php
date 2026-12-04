@extends('layouts.app')
@section('title', 'Edit Subscription Plan')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <a href="{{ url('/subscription-plans') }}">Subscription Plans</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Edit — {{ $plan->name }}</span>
@endsection

@section('content')
@php
    // Build a map: feature_id => pivot value for pre-filling
    $assignedFeatures = $plan->features->keyBy('id')->map(fn($f) => $f->pivot->value);
@endphp

<div class="page-header">
    <div class="page-header-left d-flex align-items-center gap-2">
        <a href="{{ url('/subscription-plans') }}" class="back-link"><i class="bi bi-arrow-left"></i></a>
        <div>
            <h1 class="page-title">Edit Plan — <span style="color:var(--accent);">{{ $plan->name }}</span></h1>
            <p class="page-subtitle">Update pricing plan details and features</p>
        </div>
    </div>
</div>

<form id="planForm" data-id="{{ $plan->id }}">
<div class="row g-3">
    {{-- Left: Plan Details --}}
    <div class="col-lg-5">
        <div class="card-dark p-4">
            <div class="mb-3">
                <label class="form-label">Plan Name <span style="color:#f87171;">*</span></label>
                <input type="text" name="name" class="form-control" value="{{ $plan->name }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Slug <span style="color:#f87171;">*</span></label>
                <input type="text" name="slug" class="form-control" value="{{ $plan->slug }}" required>
            </div>
            <div class="row g-2 mb-3">
                <div class="col-4">
                    <label class="form-label">Price <span style="color:#f87171;">*</span></label>
                    <input type="number" name="price" class="form-control" value="{{ $plan->price }}" step="0.01" min="0" required>
                </div>
                <div class="col-4">
                    <label class="form-label">Actual Price</label>
                    <input type="number" name="actual_price" class="form-control" value="{{ $plan->actual_price }}" placeholder="MRP" step="0.01" min="0">
                </div>
                <div class="col-4">
                    <label class="form-label">Currency</label>
                    <select name="currency" class="form-select">
                        @foreach(['INR','USD','EUR','GBP'] as $cur)
                        <option value="{{ $cur }}" {{ $plan->currency === $cur ? 'selected' : '' }}>{{ $cur }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label">One-Time Price (30d)</label>
                    <input type="number" name="one_time_price" class="form-control" value="{{ $plan->one_time_price }}" placeholder="Optional" step="0.01" min="0">
                </div>
                <div class="col-6">
                    <label class="form-label">One-Time Actual Price</label>
                    <input type="number" name="one_time_actual_price" class="form-control" value="{{ $plan->one_time_actual_price }}" placeholder="MRP" step="0.01" min="0">
                </div>
                <div class="col-12">
                    <div class="form-text">Actual price must always be greater than selling price to display discount.</div>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Billing Cycle <span style="color:#f87171;">*</span></label>
                <select name="billing_cycle" class="form-select" required>
                    @foreach(['forever','weekly','monthly','yearly','lifetime'] as $cycle)
                    <option value="{{ $cycle }}" {{ $plan->billing_cycle === $cycle ? 'selected' : '' }}>{{ ucfirst($cycle) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label">Max Teams</label>
                    <input type="number" name="max_teams" class="form-control" value="{{ $plan->max_teams }}" placeholder="Unlimited (2–10000)" min="2" max="10000">
                </div>
                <div class="col-6">
                    <label class="form-label">Max Tournaments</label>
                    <input type="number" name="max_tournaments" class="form-control" value="{{ $plan->max_tournaments }}" placeholder="Unlimited" min="1">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3">{{ $plan->description }}</textarea>
            </div>
            <div class="mb-4 d-flex align-items-center gap-2">
                <input type="checkbox" id="isActive" {{ $plan->is_active ? 'checked' : '' }} style="accent-color:var(--accent);width:1rem;height:1rem;">
                <label for="isActive" class="form-label mb-0">Active</label>
            </div>
            <button type="submit" class="btn btn-accent w-100">
                <i class="bi bi-check-lg me-1"></i> Save Changes
            </button>
            <a href="{{ url('/subscription-plans') }}" class="btn btn-muted w-100 mt-2">Cancel</a>
            <hr style="border-color:var(--border);margin:1rem 0;">
            <button type="button" id="deleteBtn" class="btn btn-danger-soft w-100">
                <i class="bi bi-trash me-1"></i> Delete Plan
            </button>
        </div>
    </div>

    {{-- Right: Features --}}
    <div class="col-lg-7">
        <div class="card-dark p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span style="font-weight:600;color:var(--text-primary);">
                    Assigned Features
                    <span class="badge badge-accent ms-1">{{ $assignedFeatures->count() }} / {{ $features->count() }}</span>
                </span>
                @if($features->isNotEmpty())
                    <button type="button" id="selectAll" class="btn btn-sm btn-accent-soft" style="font-size:.75rem;">Select All</button>
                @endif
            </div>

            @if($features->isEmpty())
                <div style="text-align:center;padding:2rem 0;color:var(--text-muted);font-size:.84rem;">
                    <i class="bi bi-toggles" style="font-size:2rem;display:block;margin-bottom:.5rem;opacity:.4;"></i>
                    No features created yet.<br>
                    <a href="{{ url('/subscription-features/create') }}" style="color:var(--accent);">Create features</a> to assign them to plans.
                </div>
            @else
                <div class="mb-2" style="font-size:.72rem;color:var(--text-muted);display:grid;grid-template-columns:1fr 1.2fr;gap:.5rem;padding:0 .25rem;">
                    <span>Feature</span><span>Value / Limit</span>
                </div>
                @foreach($features as $feature)
                @php $assigned = $assignedFeatures->has($feature->id); $pivotVal = $assignedFeatures->get($feature->id); @endphp
                <div class="feature-item mb-2" style="display:grid;grid-template-columns:1fr 1.2fr;gap:.5rem;align-items:center;">
                    <label class="perm-label" style="cursor:pointer;margin:0;">
                        <input type="checkbox" class="feature-check" data-id="{{ $feature->id }}"
                            {{ $assigned ? 'checked' : '' }} style="accent-color:var(--accent);">
                        <div>
                            <div style="font-size:.82rem;font-weight:600;color:var(--text-primary);">{{ $feature->name }}</div>
                            @if($feature->description)
                            <div style="font-size:.7rem;color:var(--text-muted);">{{ $feature->description }}</div>
                            @endif
                        </div>
                    </label>
                    <input type="text" class="form-control feature-value"
                        value="{{ $pivotVal }}"
                        placeholder="e.g. true, 10, unlimited"
                        style="font-size:.8rem;"
                        {{ $assigned ? '' : 'disabled' }}>
                </div>
                @endforeach
            @endif
        </div>
    </div>
</div>
</form>
@endsection

@push('scripts')
<script>
const planId  = document.getElementById('planForm').dataset.id;
const headers = {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    'X-CSRF-TOKEN': '{{ csrf_token() }}',
};

// Enable/disable value input when feature checked
document.querySelectorAll('.feature-check').forEach(cb => {
    cb.addEventListener('change', function() {
        const valueInput = this.closest('.feature-item').querySelector('.feature-value');
        valueInput.disabled = !this.checked;
        if (!this.checked) valueInput.value = '';
    });
});

// Select all toggle
const selectAllBtn = document.getElementById('selectAll');
if (selectAllBtn) {
    selectAllBtn.addEventListener('click', function() {
        const checks = document.querySelectorAll('.feature-check');
        const allChecked = [...checks].every(c => c.checked);
        checks.forEach(c => {
            c.checked = !allChecked;
            const vi = c.closest('.feature-item').querySelector('.feature-value');
            vi.disabled = allChecked;
            if (allChecked) vi.value = '';
        });
        this.textContent = allChecked ? 'Select All' : 'Deselect All';
    });
}

document.getElementById('planForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = this.querySelector('[type=submit]');
    btn.disabled = true; btn.textContent = 'Saving…';

    const featurePivot = {};
    document.querySelectorAll('.feature-check:checked').forEach(cb => {
        const val = cb.closest('.feature-item').querySelector('.feature-value').value.trim();
        featurePivot[cb.dataset.id] = { value: val || null };
    });

    const price = parseFloat(this.price.value);
    const actualPrice = this.actual_price.value !== '' ? parseFloat(this.actual_price.value) : null;
    const oneTimePrice = this.one_time_price.value !== '' ? parseFloat(this.one_time_price.value) : null;
    const oneTimeActualPrice = this.one_time_actual_price.value !== '' ? parseFloat(this.one_time_actual_price.value) : null;

    if (actualPrice !== null && actualPrice <= price) {
        btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Save Changes';
        alert('Actual price must be greater than the selling price.');
        return;
    }

    if (oneTimeActualPrice !== null && (oneTimePrice === null || oneTimeActualPrice <= oneTimePrice)) {
        btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Save Changes';
        alert('One-time actual price must be greater than the one-time price.');
        return;
    }

    const payload = {
        name:                  this.name.value,
        slug:                  this.slug.value,
        price,
        actual_price:          actualPrice,
        one_time_price:        oneTimePrice,
        one_time_actual_price: oneTimeActualPrice,
        currency:              this.currency.value,
        billing_cycle:         this.billing_cycle.value,
        is_active:             document.getElementById('isActive').checked,
        max_teams:             this.max_teams.value ? parseInt(this.max_teams.value) : null,
        max_tournaments:       this.max_tournaments.value ? parseInt(this.max_tournaments.value) : null,
        description:           this.description.value || null,
        feature_pivot:         featurePivot,
    };

    const res = await fetch(`/subscription-plans/${planId}`, {
        method: 'PUT', headers, body: JSON.stringify(payload),
    });
    const json = await res.json();
    if (res.ok) window.location.href = '/subscription-plans';
    else {
        btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Save Changes';
        alert(Object.values(json.errors ?? { m: json.message }).flat().join('\n'));
    }
});

document.getElementById('deleteBtn').addEventListener('click', async function() {
    if (!confirm('Delete plan "{{ $plan->name }}"? This cannot be undone.')) return;
    const res = await fetch(`/subscription-plans/${planId}`, {
        method: 'DELETE', headers,
    });
    if (res.ok) window.location.href = '/subscription-plans';
    else { const j = await res.json(); alert(j.message); }
});
</script>
@endpush
