@extends('layouts.app')
@section('title', 'Add User')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <a href="{{ url('/users') }}">Users</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Add User</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center gap-2">
        <a href="{{ url('/users') }}" class="back-link"><i class="bi bi-arrow-left"></i></a>
        <div>
            <h1 class="page-title">Add User</h1>
            <p class="page-subtitle">Create a new user account and assign a role</p>
        </div>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="card-dark p-4">
            @if($errors->any())
            <div class="tx-alert tx-alert-danger mb-4">
                <i class="bi bi-exclamation-circle-fill"></i>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <form action="{{ url('/users') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Full Name <span style="color:#f87171;">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="John Doe" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email Address <span style="color:#f87171;">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="john@example.com" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password <span style="color:#f87171;">*</span></label>
                    <input type="password" name="password" class="form-control" placeholder="Min. 8 characters" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Confirm Password <span style="color:#f87171;">*</span></label>
                    <input type="password" name="password_confirmation" class="form-control" placeholder="Repeat password" required>
                </div>
                <div class="mb-4">
                    <label class="form-label">Role <span style="color:var(--text-muted);">(optional)</span></label>
                    <select name="role" class="form-select">
                        <option value="">— No role —</option>
                        @foreach($roles as $role)
                        <option value="{{ $role->name }}" {{ old('role') == $role->name ? 'selected' : '' }}>
                            {{ $role->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ url('/users') }}" class="btn btn-muted w-50">Cancel</a>
                    <button type="submit" class="btn btn-accent w-50">
                        <i class="bi bi-person-plus me-1"></i> Create User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
