@extends('layouts.app')
@section('title', 'Profile Settings')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Profile Settings</span>
@endsection

@push('styles')
<style>
    .profile-avatar-lg {
        width: 3.5rem;
        height: 3.5rem;
        border-radius: .85rem;
        background: var(--accent-soft);
        border: 1px solid rgba(249,115,22,.35);
        color: var(--accent);
        font-size: 1.25rem;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        text-transform: uppercase;
    }
    .pwd-rule-item {
        font-size: .74rem;
        color: var(--text-muted);
        display: flex;
        align-items: center;
        gap: .4rem;
    }
    .pwd-rule-item.passed {
        color: #34d399;
    }
</style>
@endpush

@section('content')
@php
    $nameParts = preg_split('/\s+/', trim((string) ($profile['name'] ?? 'A')));
    $initials = count($nameParts) > 1
        ? strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[1], 0, 1))
        : strtoupper(substr((string) ($profile['name'] ?? 'A'), 0, 2));
    $hasPassword = (bool) ($profile['has_password'] ?? true);
    $googleConnected = (bool) ($profile['google_connected'] ?? false);
@endphp

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Admin Profile &amp; Security</h1>
        <p class="page-subtitle">Update your administrator display name, username, and login password</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('dashboard') }}" class="btn btn-muted btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>
</div>

{{-- Profile Summary Card --}}
<div class="card-dark p-3 p-sm-4 mb-4">
    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <div class="profile-avatar-lg overflow-hidden">
                @if(!empty($profile['avatar']))
                    <img src="{{ $profile['avatar'] }}" alt="{{ $profile['name'] }}" class="w-100 h-100 object-fit-cover">
                @else
                    {{ $initials }}
                @endif
            </div>
            <div class="min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h2 class="fs-5 fw-bold mb-0 text-truncate">{{ $profile['name'] }}</h2>
                    @if(!empty($profile['username']))
                        <span class="badge badge-muted font-monospace">{{ '@' . $profile['username'] }}</span>
                    @endif
                    @if(!empty($profile['role']))
                        <span class="badge badge-accent">{{ $profile['role'] }}</span>
                    @endif
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-1 small text-secondary">
                    <span>{{ $profile['email'] }}</span>
                    @if(!empty($profile['email_verified_at']))
                        <span class="badge badge-success"><i class="bi bi-patch-check-fill me-1"></i>Verified</span>
                    @endif
                    @if($googleConnected)
                        <span class="badge badge-muted"><i class="bi bi-google me-1"></i>Google Connected</span>
                    @endif
                </div>
                <div class="small mt-1" style="color:var(--text-muted);font-size:.74rem;">
                    @if(!empty($profile['created_at']))
                        <span class="me-3"><i class="bi bi-calendar3 me-1"></i>Joined {{ \Carbon\Carbon::parse($profile['created_at'])->format('M d, Y') }}</span>
                    @endif
                    @if(!empty($profile['last_login_at']))
                        <span><i class="bi bi-clock me-1"></i>Last login {{ \Carbon\Carbon::parse($profile['last_login_at'])->format('M d, Y H:i') }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 align-items-start">
    {{-- Account Details Form --}}
    <div class="col-lg-6">
        <div class="card-dark p-3 p-sm-4">
            <h3 class="fs-6 fw-bold mb-1"><i class="bi bi-person-vcard me-2 text-accent"></i>Account Details</h3>
            <p class="small text-secondary mb-4">Manage your display name and handle. Email is locked for account security.</p>

            <form method="POST" action="{{ route('admin.profile.update') }}">
                @csrf
                @method('PUT')

                {{-- Non-editable Email --}}
                <div class="mb-3">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <label class="form-label mb-0">Email Address</label>
                        <span class="badge badge-muted"><i class="bi bi-lock-fill me-1"></i>Non-editable</span>
                    </div>
                    <div class="input-group">
                        <input
                            type="email"
                            class="form-control"
                            value="{{ $profile['email'] }}"
                            disabled
                            readonly
                            aria-readonly="true"
                        >
                        <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                    </div>
                    @error('email')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @else
                        <div class="form-text">Your administrator login email cannot be changed.</div>
                    @enderror
                </div>

                {{-- Full Name --}}
                <div class="mb-3">
                    <label for="adminProfileName" class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input
                        id="adminProfileName"
                        type="text"
                        name="name"
                        value="{{ old('name', $profile['name']) }}"
                        minlength="2"
                        maxlength="100"
                        required
                        class="form-control @error('name') is-invalid @enderror"
                        placeholder="Enter your full name"
                    >
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Username --}}
                <div class="mb-4">
                    <label for="adminProfileUsername" class="form-label">Username <span style="color:var(--text-muted);">(optional)</span></label>
                    <div class="input-group">
                        <span class="input-group-text">@</span>
                        <input
                            id="adminProfileUsername"
                            type="text"
                            name="username"
                            value="{{ old('username', $profile['username']) }}"
                            maxlength="50"
                            class="form-control @error('username') is-invalid @enderror"
                            placeholder="admin_handle"
                        >
                        @error('username')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="form-text">3–50 characters using letters, numbers, dots, underscores, or hyphens.</div>
                </div>

                {{-- Personal Gemini API Key --}}
                <div class="mb-4 pt-3 border-top border-secondary">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <div class="d-flex align-items-center gap-2">
                            <label for="adminGeminiApiKey" class="form-label mb-0">
                                Google Gemini API Key <span style="color:var(--text-muted);">(optional)</span>
                            </label>
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-info rounded-circle p-0 d-inline-flex align-items-center justify-content-center"
                                style="width:20px;height:20px;"
                                data-bs-toggle="collapse"
                                data-bs-target="#adminGeminiKeyGuide"
                                aria-expanded="false"
                                title="How to get a Google Gemini API key"
                            >
                                <i class="bi bi-info"></i>
                            </button>
                        </div>
                        @if(!empty($profile['has_gemini_api_key']))
                            <span class="badge bg-success bg-opacity-25 text-success">
                                Saved ({{ $profile['gemini_api_key_masked'] }})
                            </span>
                        @endif
                    </div>

                    <div class="collapse mb-2" id="adminGeminiKeyGuide">
                        <div class="p-3 rounded border border-info border-opacity-25 small" style="background:rgba(14,165,233,.08);">
                            <div class="fw-bold text-info mb-1"><i class="bi bi-stars me-1"></i>How to get a free Google Gemini API Key</div>
                            <ol class="mb-0 ps-3">
                                <li>Visit <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener noreferrer" class="text-info">Google AI Studio</a> and sign in with Google.</li>
                                <li>Click <strong>Create API Key</strong> and pick or create a Google Cloud project.</li>
                                <li>Copy the generated key (<code>AIza...</code>) and paste it here.</li>
                                <li>Click <strong>Save Profile</strong>. TournaX encrypts your key and uses it instead of <code>.env</code>.</li>
                            </ol>
                        </div>
                    </div>

                    <input
                        id="adminGeminiApiKey"
                        type="password"
                        name="gemini_api_key"
                        maxlength="255"
                        autocomplete="off"
                        class="form-control font-monospace @error('gemini_api_key') is-invalid @enderror"
                        placeholder="{{ !empty($profile['has_gemini_api_key']) ? 'Leave blank to keep saved key, or paste new key' : 'AIza... (optional)' }}"
                    >
                    @error('gemini_api_key')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    @if(!empty($profile['has_gemini_api_key']))
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="clear_gemini_api_key" value="1" id="adminClearGeminiKey">
                            <label class="form-check-label small text-secondary" for="adminClearGeminiKey">
                                Remove saved Gemini API key (fall back to .env key)
                            </label>
                        </div>
                    @endif
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-accent fw-semibold px-4">
                        <i class="bi bi-check2-circle me-1"></i> Save Profile Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Change / Set Password Form --}}
    <div class="col-lg-6">
        <div class="card-dark p-3 p-sm-4">
            <h3 class="fs-6 fw-bold mb-1">
                <i class="bi bi-key me-2 text-accent"></i>{{ $hasPassword ? 'Change Password' : 'Set Password' }}
            </h3>
            <p class="small text-secondary mb-4">
                {{ $hasPassword
                    ? 'Use a strong password with uppercase, lowercase, number, and symbol.'
                    : 'You signed in with Google. Set a password with uppercase, lowercase, number, and symbol to also log in with your email and password.' }}
            </p>

            <form method="POST" action="{{ route('admin.profile.password') }}">
                @csrf
                @method('PUT')

                @if($hasPassword)
                <div class="mb-3">
                    <label for="adminCurrentPwd" class="form-label">Current Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input
                            id="adminCurrentPwd"
                            type="password"
                            name="current_password"
                            required
                            autocomplete="current-password"
                            class="form-control @error('current_password') is-invalid @enderror"
                            placeholder="Enter current password"
                        >
                        <button type="button" class="btn btn-muted border border-secondary border-opacity-25 js-toggle-pwd" data-target="adminCurrentPwd" aria-label="Toggle visibility">
                            <i class="bi bi-eye"></i>
                        </button>
                        @error('current_password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                @endif

                <div class="mb-3">
                    <label for="adminNewPwd" class="form-label">New Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input
                            id="adminNewPwd"
                            type="password"
                            name="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="Enter new password"
                        >
                        <button type="button" class="btn btn-muted border border-secondary border-opacity-25 js-toggle-pwd" data-target="adminNewPwd" aria-label="Toggle visibility">
                            <i class="bi bi-eye"></i>
                        </button>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-1 mt-2" id="adminPwdRules">
                        <div class="col-6 pwd-rule-item" data-rule="len"><i class="bi bi-circle"></i><span>8+ characters</span></div>
                        <div class="col-6 pwd-rule-item" data-rule="case"><i class="bi bi-circle"></i><span>Upper &amp; lowercase</span></div>
                        <div class="col-6 pwd-rule-item" data-rule="num"><i class="bi bi-circle"></i><span>At least 1 number</span></div>
                        <div class="col-6 pwd-rule-item" data-rule="sym"><i class="bi bi-circle"></i><span>At least 1 symbol</span></div>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="adminConfirmPwd" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input
                            id="adminConfirmPwd"
                            type="password"
                            name="password_confirmation"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            class="form-control"
                            placeholder="Re-enter new password"
                        >
                        <button type="button" class="btn btn-muted border border-secondary border-opacity-25 js-toggle-pwd" data-target="adminConfirmPwd" aria-label="Toggle visibility">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <div id="adminPwdMatchHint" class="small mt-1"></div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-muted fw-semibold px-4 border border-secondary border-opacity-25">
                        <i class="bi bi-shield-lock me-1"></i> {{ $hasPassword ? 'Update Password' : 'Set Password' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    document.querySelectorAll('.js-toggle-pwd').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.getAttribute('data-target'));
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    });

    const newInput = document.getElementById('adminNewPwd');
    const confirmInput = document.getElementById('adminConfirmPwd');
    const matchHint = document.getElementById('adminPwdMatchHint');
    const rulesWrap = document.getElementById('adminPwdRules');

    const updateChecks = () => {
        const val = newInput?.value || '';
        const status = {
            len: val.length >= 8,
            case: /[a-z]/.test(val) && /[A-Z]/.test(val),
            num: /\d/.test(val),
            sym: /[^A-Za-z0-9]/.test(val),
        };
        rulesWrap?.querySelectorAll('[data-rule]').forEach((item) => {
            const ok = Boolean(status[item.getAttribute('data-rule')]);
            item.classList.toggle('passed', ok);
            const icon = item.querySelector('i');
            if (icon) icon.className = ok ? 'bi bi-check-circle-fill' : 'bi bi-circle';
        });

        const confirmVal = confirmInput?.value || '';
        if (!confirmVal) {
            matchHint.textContent = '';
            return;
        }
        if (val === confirmVal) {
            matchHint.innerHTML = '<span class="text-success"><i class="bi bi-check2 me-1"></i>Passwords match</span>';
        } else {
            matchHint.innerHTML = '<span class="text-danger">Passwords do not match.</span>';
        }
    };

    newInput?.addEventListener('input', updateChecks);
    confirmInput?.addEventListener('input', updateChecks);
})();
</script>
@endpush

