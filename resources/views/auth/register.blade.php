@extends('layouts.guest')
@section('title', 'Register')

@section('content')
    <h5 class="text-center mb-1" style="color:#f1f5f9; font-weight:600;">Create your account</h5>
    <p class="text-center mb-4" style="color:#64748b; font-size:.85rem;">Join TournaX today</p>

    @if ($errors->any())
        <div class="alert-danger-dark mb-3">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}">
        @csrf

        {{-- Role Selection --}}
        <div class="mb-4">
            <label class="form-label mb-2">I want to join as</label>
            <div class="row g-2">
                <div class="col-6">
                    <input type="radio" name="role" id="role_player" value="player"
                           class="d-none" {{ old('role', 'player') === 'player' ? 'checked' : '' }}>
                    <label for="role_player" class="d-block">
                        <div class="role-card text-center">
                            <div class="role-icon mb-1"><i class="bi bi-controller"></i></div>
                            <div class="role-title">Player</div>
                            <div class="role-desc">Join & compete in tournaments</div>
                        </div>
                    </label>
                </div>
                <div class="col-6">
                    <input type="radio" name="role" id="role_organizer" value="organizer"
                           class="d-none" {{ old('role') === 'organizer' ? 'checked' : '' }}>
                    <label for="role_organizer" class="d-block">
                        <div class="role-card text-center">
                            <div class="role-icon mb-1"><i class="bi bi-trophy"></i></div>
                            <div class="role-title">Organizer</div>
                            <div class="role-desc">Create & manage tournaments</div>
                        </div>
                    </label>
                </div>
            </div>
            @error('role')
                <div class="mt-1" style="color:#f87171; font-size:.78rem;">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control"
                   value="{{ old('name') }}" placeholder="John Doe" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control"
                   value="{{ old('email') }}" placeholder="you@example.com" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control"
                   placeholder="Min. 8 characters" required>
        </div>

        <div class="mb-4">
            <label class="form-label">Confirm Password</label>
            <input type="password" name="password_confirmation" class="form-control"
                   placeholder="Repeat password" required>
        </div>

        <button type="submit" class="btn btn-accent w-100">Create Account</button>
    </form>

    <hr class="auth-divider">

    <p class="text-center mb-0" style="font-size:.83rem; color:#64748b;">
        Already have an account?
        <a href="{{ route('login') }}" style="color:#f97316; text-decoration:none;">Sign in</a>
    </p>
@endsection
