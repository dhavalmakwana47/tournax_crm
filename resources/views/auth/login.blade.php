@extends('layouts.guest')
@section('title', 'Login')

@section('content')
    <h5 class="text-center mb-1" style="color:#f1f5f9; font-weight:600;">Welcome back</h5>
    <p class="text-center mb-4" style="color:#64748b; font-size:.85rem;">Sign in to your account</p>

    @if ($errors->any())
        <div class="alert-danger-dark mb-3">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control"
                   value="{{ old('email') }}" placeholder="you@example.com" required autofocus>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control"
                   placeholder="••••••••" required>
        </div>

        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label" for="remember" style="color:#94a3b8; font-size:.82rem;">
                    Remember me
                </label>
            </div>
        </div>

        <button type="submit" class="btn btn-accent w-100 fw-600">Sign In</button>
    </form>

    <hr class="auth-divider">

    <p class="text-center mb-0" style="font-size:.83rem; color:#64748b;">
        Don't have an account?
        <a href="{{ route('register') }}" style="color:#f97316; text-decoration:none;">Register</a>
    </p>
@endsection
