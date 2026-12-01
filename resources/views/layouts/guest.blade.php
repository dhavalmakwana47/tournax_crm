<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TournaX – @yield('title')</title>
    @include('layouts.partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <style>
        .auth-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0f172a;
        }
        .auth-card {
            width: 100%;
            max-width: 440px;
            background: #1e293b;
            border: 1px solid rgba(255,255,255,.06);
            border-radius: 1rem;
            padding: 2.5rem 2rem;
        }
        .auth-brand {
            font-size: 1.6rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: .04em;
            text-align: center;
            margin-bottom: 1.75rem;
        }
        .auth-brand span { color: #f97316; }
        .auth-divider {
            border-color: rgba(255,255,255,.08);
            margin: 1.25rem 0;
        }
        .role-card {
            border: 2px solid rgba(255,255,255,.1);
            border-radius: .6rem;
            padding: .75rem 1rem;
            cursor: pointer;
            transition: border-color .18s, background .18s;
            background: transparent;
        }
        .role-card:hover { border-color: #f97316; background: rgba(249,115,22,.06); }
        input[type="radio"]:checked + label .role-card {
            border-color: #f97316;
            background: rgba(249,115,22,.1);
        }
        .role-icon { font-size: 1.4rem; color: #f97316; }
        .role-title { font-size: .875rem; font-weight: 600; color: #f1f5f9; }
        .role-desc  { font-size: .75rem; color: #64748b; }
    </style>
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-brand">Tourna<span>X</span></div>
        @yield('content')
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
