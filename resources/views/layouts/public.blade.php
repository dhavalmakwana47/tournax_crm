<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'TournaX – Compete. Organize. Dominate.')</title>
    @include('layouts.partials.favicon')
    @include('layouts.partials.gtm')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --accent: #f97316; --bg: #0f172a; --surface: #1e293b; --border: rgba(255,255,255,.07); }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body { background: var(--bg); color: #e2e8f0; font-family: 'Segoe UI', sans-serif; }

        /* ── Navbar ── */
        .navbar {
            position: fixed; top: 0; width: 100%; z-index: 999;
            padding: .9rem 0;
            background: rgba(15,23,42,.85);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            transition: background .3s;
        }
        .navbar-brand { font-size: 1.35rem; font-weight: 800; color: #fff !important; letter-spacing: .03em; }
        .navbar-brand span { color: var(--accent); }
        .nav-link { color: rgba(255,255,255,.65) !important; font-size: .875rem; transition: color .18s; }
        .nav-link:hover { color: #fff !important; }
        .btn-nav-login {
            padding: .4rem 1.1rem;
            border: 1px solid rgba(255,255,255,.18);
            border-radius: .5rem;
            color: #e2e8f0 !important;
            font-size: .85rem;
            transition: border-color .18s, color .18s;
        }
        .btn-nav-login:hover { border-color: var(--accent); color: #fff !important; }
        .btn-nav-register {
            padding: .4rem 1.2rem;
            background: var(--accent);
            border-radius: .5rem;
            color: #fff !important;
            font-size: .85rem;
            font-weight: 600;
            transition: background .18s;
            text-decoration: none;
        }
        .btn-nav-register:hover { background: #ea6c0a; }

        /* ── Footer ── */
        footer {
            background: var(--surface);
            border-top: 1px solid var(--border);
            padding: 2rem 0;
        }
        .footer-brand { font-size: 1.1rem; font-weight: 800; color: #fff; }
        .footer-brand span { color: var(--accent); }
        .footer-copy { font-size: .8rem; color: #475569; }
        .footer-links a { color: #64748b; font-size: .82rem; text-decoration: none; transition: color .18s; }
        .footer-links a:hover { color: var(--accent); }
        .footer-socials a { color: #64748b; font-size: 1.05rem; text-decoration: none; transition: color .18s, transform .15s; display: inline-flex; align-items: center; }
        .footer-socials a:hover { color: var(--accent); transform: translateY(-1.5px); }

        @yield('styles')
    </style>
</head>
<body>

{{-- ── Navbar ── --}}
<nav class="navbar">
    <div class="container">
        <a class="navbar-brand" href="/">Tourna<span>X</span></a>

        <div class="d-flex align-items-center gap-2 ms-auto">
            @auth
                @if(auth()->user()->hasRole('Organizer'))
                    <a href="{{ url('/organizer/dashboard') }}" class="btn-nav-register">Dashboard</a>
                @elseif(auth()->user()->hasRole('Player'))
                    <a href="{{ url('/player/dashboard') }}" class="btn-nav-register">Dashboard</a>
                @else
                    <a href="{{ url('/dashboard') }}" class="btn-nav-register">Dashboard</a>
                @endif
            @else
                <a href="{{ url('/portal/login') }}" class="btn-nav-login text-decoration-none">Login</a>
                <a href="{{ url('/portal/register') }}" class="btn-nav-register">Register</a>
            @endauth
        </div>
    </div>
</nav>

@yield('content')

{{-- ── Footer ── --}}
<footer>
    <div class="container">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="footer-brand">Tourna<span>X</span></div>
                <span class="text-muted opacity-25 d-none d-sm-inline">|</span>
                <div class="footer-copy">© {{ date('Y') }} TournaX. All rights reserved.</div>
            </div>
            <div class="footer-links d-flex gap-3">
                <a href="#features">Features</a>
                <a href="#how-it-works">How It Works</a>
                <a href="{{ url('/portal/login') }}">Login</a>
                <a href="{{ url('/portal/register') }}">Register</a>
                <a href="{{ route('privacy-policy') }}">Privacy Policy</a>
                <a href="{{ route('faq') }}">FAQ</a>
            </div>
            <div class="footer-socials d-flex gap-3 align-items-center">
                <a href="https://linkedin.com" target="_blank" title="LinkedIn"><i class="bi bi-linkedin"></i></a>
                <a href="https://instagram.com" target="_blank" title="Instagram"><i class="bi bi-instagram"></i></a>
                <a href="https://youtube.com" target="_blank" title="YouTube"><i class="bi bi-youtube"></i></a>
                <a href="https://facebook.com" target="_blank" title="Facebook"><i class="bi bi-facebook"></i></a>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
