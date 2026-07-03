<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TournaX – Compete. Organize. Dominate.</title>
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

        /* ── Hero ── */
        .hero {
            min-height: 100vh;
            display: flex; align-items: center;
            padding: 7rem 0 4rem;
            background: radial-gradient(ellipse 80% 60% at 50% -10%, rgba(249,115,22,.18) 0%, transparent 70%),
                        var(--bg);
            overflow: hidden;
            position: relative;
        }
        .hero::before {
            content: '';
            position: absolute; inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23f97316' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .hero-eyebrow {
            display: inline-flex; align-items: center; gap: .5rem;
            background: rgba(249,115,22,.1);
            border: 1px solid rgba(249,115,22,.25);
            border-radius: 2rem;
            padding: .3rem .9rem;
            font-size: .75rem; color: var(--accent); font-weight: 600;
            letter-spacing: .06em; text-transform: uppercase;
            margin-bottom: 1.5rem;
        }
        .hero h1 {
            font-size: clamp(2.4rem, 6vw, 4rem);
            font-weight: 800; line-height: 1.1;
            color: #f1f5f9;
            margin-bottom: 1.25rem;
        }
        .hero h1 span { color: var(--accent); }
        .hero-sub {
            font-size: 1.05rem; color: #94a3b8; line-height: 1.7;
            max-width: 520px; margin-bottom: 2rem;
        }
        .btn-hero-primary {
            padding: .75rem 2rem;
            background: var(--accent); color: #fff;
            border: none; border-radius: .6rem;
            font-size: .95rem; font-weight: 600;
            text-decoration: none; display: inline-flex; align-items: center; gap: .5rem;
            transition: background .18s, transform .18s;
        }
        .btn-hero-primary:hover { background: #ea6c0a; color: #fff; transform: translateY(-1px); }
        .btn-hero-secondary {
            padding: .75rem 2rem;
            background: transparent; color: #e2e8f0;
            border: 1px solid rgba(255,255,255,.18);
            border-radius: .6rem;
            font-size: .95rem; font-weight: 500;
            text-decoration: none; display: inline-flex; align-items: center; gap: .5rem;
            transition: border-color .18s, color .18s;
        }
        .btn-hero-secondary:hover { border-color: var(--accent); color: var(--accent); }

        .hero-stats {
            display: flex; gap: 2.5rem; margin-top: 3rem;
            padding-top: 2rem;
            border-top: 1px solid var(--border);
        }
        .hero-stat-num { font-size: 1.6rem; font-weight: 800; color: #f1f5f9; }
        .hero-stat-label { font-size: .75rem; color: #64748b; text-transform: uppercase; letter-spacing: .06em; }

        .hero-visual {
            position: relative;
            display: flex; justify-content: center; align-items: center;
        }
        .hero-card-main {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 1rem;
            padding: 1.5rem;
            width: 100%; max-width: 380px;
            box-shadow: 0 25px 60px rgba(0,0,0,.4);
        }
        .hero-card-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 1.25rem;
        }
        .tournament-badge {
            font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .08em;
            background: rgba(249,115,22,.15); color: var(--accent);
            padding: .25rem .65rem; border-radius: 2rem;
        }
        .live-dot {
            display: inline-flex; align-items: center; gap: .35rem;
            font-size: .75rem; color: #34d399;
        }
        .live-dot::before {
            content: ''; width: 7px; height: 7px; border-radius: 50%;
            background: #34d399;
            animation: pulse-dot 1.5s infinite;
        }
        @keyframes pulse-dot { 0%,100%{opacity:1} 50%{opacity:.3} }

        .team-row {
            display: flex; align-items: center; justify-content: space-between;
            padding: .75rem 0;
            border-bottom: 1px solid var(--border);
        }
        .team-row:last-child { border-bottom: none; }
        .team-rank { font-size: .75rem; color: #64748b; width: 1.2rem; }
        .team-name { font-size: .875rem; font-weight: 600; color: #f1f5f9; flex: 1; margin-left: .75rem; }
        .team-pts { font-size: .875rem; font-weight: 700; color: var(--accent); }
        .team-badge {
            width: 2rem; height: 2rem; border-radius: .4rem;
            display: flex; align-items: center; justify-content: center;
            font-size: .75rem; font-weight: 800; color: #fff;
            margin-left: .5rem;
        }

        .floating-chip {
            position: absolute;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: .75rem;
            padding: .6rem 1rem;
            font-size: .78rem; color: #f1f5f9;
            box-shadow: 0 8px 24px rgba(0,0,0,.3);
            display: flex; align-items: center; gap: .5rem;
            white-space: nowrap;
        }
        .chip-icon { font-size: 1rem; color: var(--accent); }

        /* ── Section commons ── */
        section { padding: 5rem 0; }
        .section-eyebrow {
            font-size: .72rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: .1em; color: var(--accent);
            margin-bottom: .6rem;
        }
        .section-title {
            font-size: clamp(1.6rem, 4vw, 2.4rem);
            font-weight: 800; color: #f1f5f9; line-height: 1.2;
            margin-bottom: 1rem;
        }
        .section-sub { font-size: .95rem; color: #94a3b8; max-width: 540px; line-height: 1.7; }

        /* ── Features ── */
        .features { background: var(--surface); border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); }
        .feature-card {
            background: rgba(255,255,255,.03);
            border: 1px solid var(--border);
            border-radius: .875rem;
            padding: 1.75rem;
            height: 100%;
            transition: border-color .2s, transform .2s;
        }
        .feature-card:hover { border-color: rgba(249,115,22,.35); transform: translateY(-3px); }
        .feature-icon {
            width: 3rem; height: 3rem;
            background: rgba(249,115,22,.12);
            border-radius: .75rem;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; color: var(--accent);
            margin-bottom: 1rem;
        }
        .feature-title { font-size: 1rem; font-weight: 700; color: #f1f5f9; margin-bottom: .5rem; }
        .feature-desc { font-size: .85rem; color: #94a3b8; line-height: 1.6; }

        /* ── How it works ── */
        .step-number {
            width: 2.75rem; height: 2.75rem;
            border-radius: 50%;
            background: rgba(249,115,22,.12);
            border: 2px solid rgba(249,115,22,.3);
            display: flex; align-items: center; justify-content: center;
            font-size: 1rem; font-weight: 800; color: var(--accent);
            flex-shrink: 0;
        }
        .step-connector {
            width: 2px; height: 2.5rem;
            background: linear-gradient(to bottom, rgba(249,115,22,.3), transparent);
            margin: .4rem auto;
        }

        /* ── CTA ── */
        .cta-section {
            background: radial-gradient(ellipse 100% 80% at 50% 50%, rgba(249,115,22,.12) 0%, transparent 70%),
                        var(--bg);
            border-top: 1px solid var(--border);
        }
        .cta-box {
            background: var(--surface);
            border: 1px solid rgba(249,115,22,.2);
            border-radius: 1.25rem;
            padding: 3.5rem 2rem;
            text-align: center;
        }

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
    </style>
</head>
<body>

{{-- ── Navbar ── --}}
<nav class="navbar">
    <div class="container">
        <a class="navbar-brand" href="/">Tourna<span>X</span></a>

        <div class="d-flex align-items-center gap-2 ms-auto">
            @auth
                <a href="{{ url('/dashboard') }}" class="btn-nav-register">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="btn-nav-login text-decoration-none">Login</a>
                <a href="{{ route('register') }}" class="btn-nav-register">Register</a>
            @endauth
        </div>
    </div>
</nav>

{{-- ── Hero ── --}}
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="hero-eyebrow">
                    <i class="bi bi-trophy-fill"></i> The Ultimate Tournament Platform
                </div>
                <h1>Compete.<br>Organize.<br><span>Dominate.</span></h1>
                <p class="hero-sub">
                    TournaX brings players and organizers together. Create tournaments,
                    build your team, climb leaderboards — all in one powerful platform.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="btn-hero-primary">
                        Get Started Free <i class="bi bi-arrow-right"></i>
                    </a>
                    <a href="#how-it-works" class="btn-hero-secondary">
                        <i class="bi bi-play-circle"></i> How It Works
                    </a>
                </div>
                <div class="hero-stats">
                    <div>
                        <div class="hero-stat-num">10K+</div>
                        <div class="hero-stat-label">Players</div>
                    </div>
                    <div>
                        <div class="hero-stat-num">500+</div>
                        <div class="hero-stat-label">Tournaments</div>
                    </div>
                    <div>
                        <div class="hero-stat-num">50+</div>
                        <div class="hero-stat-label">Games</div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="hero-visual">
                    {{-- Floating chips --}}
                    <div class="floating-chip" style="top:-1rem; right:0;">
                        <span class="chip-icon"><i class="bi bi-shield-check"></i></span>
                        New tournament created!
                    </div>
                    <div class="floating-chip" style="bottom:2rem; left:-1rem;">
                        <span class="chip-icon"><i class="bi bi-person-plus"></i></span>
                        Team joined the bracket
                    </div>

                    <div class="hero-card-main">
                        <div class="hero-card-header">
                            <span class="tournament-badge"><i class="bi bi-controller me-1"></i> Live Tournament</span>
                            <span class="live-dot">Live</span>
                        </div>
                        <div style="font-size:.95rem; font-weight:700; color:#f1f5f9; margin-bottom:.25rem;">
                            TournaX Championship S1
                        </div>
                        <div style="font-size:.78rem; color:#64748b; margin-bottom:1.25rem;">
                            Round 3 — Quarterfinals &nbsp;·&nbsp; Best of 3
                        </div>

                        <div style="font-size:.7rem; text-transform:uppercase; letter-spacing:.08em; color:#475569; margin-bottom:.5rem;">
                            Leaderboard
                        </div>

                        <div class="team-row">
                            <span class="team-rank">1</span>
                            <div class="team-badge" style="background:#f97316;">S</div>
                            <span class="team-name">StormX</span>
                            <span class="team-pts">320 pts</span>
                        </div>
                        <div class="team-row">
                            <span class="team-rank">2</span>
                            <div class="team-badge" style="background:#6366f1;">N</div>
                            <span class="team-name">NightOwls</span>
                            <span class="team-pts">295 pts</span>
                        </div>
                        <div class="team-row">
                            <span class="team-rank">3</span>
                            <div class="team-badge" style="background:#14b8a6;">P</div>
                            <span class="team-name">PhantomRise</span>
                            <span class="team-pts">270 pts</span>
                        </div>
                        <div class="team-row">
                            <span class="team-rank" style="color:#94a3b8;">4</span>
                            <div class="team-badge" style="background:#334155;">V</div>
                            <span class="team-name" style="color:#94a3b8;">VoidSquad</span>
                            <span class="team-pts" style="color:#64748b;">240 pts</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ── Features ── --}}
<section class="features" id="features">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-eyebrow">Features</div>
            <div class="section-title">Everything you need to run tournaments</div>
            <p class="section-sub mx-auto">
                Whether you're a competitive player or a professional organizer,
                TournaX has the tools to take your game to the next level.
            </p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bi bi-trophy"></i></div>
                    <div class="feature-title">Tournament Management</div>
                    <p class="feature-desc">Create and manage single elimination, double elimination, round robin, and swiss format tournaments with full bracket control.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bi bi-people"></i></div>
                    <div class="feature-title">Team Builder</div>
                    <p class="feature-desc">Form squads, invite players, assign roles, and manage your roster. Keep your team organized from recruitment to competition.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bi bi-bar-chart-line"></i></div>
                    <div class="feature-title">Live Leaderboards</div>
                    <p class="feature-desc">Real-time rankings across matches, rounds, and full tournaments. Track kills, scores, and standings as the action unfolds.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bi bi-controller"></i></div>
                    <div class="feature-title">Multi-Game Support</div>
                    <p class="feature-desc">Host tournaments across multiple games. Each game supports custom maps, point systems, and in-game player profiles.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bi bi-bell"></i></div>
                    <div class="feature-title">Smart Notifications</div>
                    <p class="feature-desc">Stay in the loop with match schedules, team invitations, tournament updates, and result announcements — all in one place.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bi bi-shield-lock"></i></div>
                    <div class="feature-title">Role-Based Access</div>
                    <p class="feature-desc">Granular permissions for players, organizers, and admins. Keep your platform secure and well-governed at every level.</p>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ── How it works ── --}}
<section id="how-it-works">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-5">
                <div class="section-eyebrow">How It Works</div>
                <div class="section-title">Up and running in minutes</div>
                <p class="section-sub">
                    TournaX makes it simple for both players and organizers to get into the action quickly.
                </p>
            </div>
            <div class="col-lg-7">
                <div class="row g-4">
                    <div class="col-sm-6">
                        <div style="background:var(--surface); border:1px solid var(--border); border-radius:.875rem; padding:1.5rem; height:100%;">
                            <div class="step-number mb-3">1</div>
                            <div style="font-weight:700; color:#f1f5f9; margin-bottom:.4rem;">Create Account</div>
                            <p style="font-size:.84rem; color:#94a3b8; line-height:1.6;">Register as a Player or Organizer. Your role shapes your entire experience on the platform.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div style="background:var(--surface); border:1px solid var(--border); border-radius:.875rem; padding:1.5rem; height:100%;">
                            <div class="step-number mb-3">2</div>
                            <div style="font-weight:700; color:#f1f5f9; margin-bottom:.4rem;">Build Your Team</div>
                            <p style="font-size:.84rem; color:#94a3b8; line-height:1.6;">Players create or join teams. Invite teammates, set roles, and get your squad competition-ready.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div style="background:var(--surface); border:1px solid var(--border); border-radius:.875rem; padding:1.5rem; height:100%;">
                            <div class="step-number mb-3">3</div>
                            <div style="font-weight:700; color:#f1f5f9; margin-bottom:.4rem;">Join or Host</div>
                            <p style="font-size:.84rem; color:#94a3b8; line-height:1.6;">Players register for open tournaments. Organizers create events, set formats, and manage brackets.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div style="background:var(--surface); border:1px solid rgba(249,115,22,.3); border-radius:.875rem; padding:1.5rem; height:100%; background: rgba(249,115,22,.05);">
                            <div class="step-number mb-3">4</div>
                            <div style="font-weight:700; color:#f1f5f9; margin-bottom:.4rem;">Compete & Win</div>
                            <p style="font-size:.84rem; color:#94a3b8; line-height:1.6;">Play matches, track live scores, climb the leaderboard, and claim your prize and glory.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ── CTA ── --}}
<section class="cta-section">
    <div class="container">
        <div class="cta-box">
            <div class="section-eyebrow text-center">Ready to Play?</div>
            <div class="section-title text-center mb-3">Join TournaX today</div>
            <p class="section-sub mx-auto text-center mb-4">
                Whether you're here to compete as a player or organize the next big championship,
                TournaX gives you everything you need.
            </p>
            <div class="d-flex flex-wrap gap-3 justify-content-center">
                <a href="{{ route('register') }}?role=player" class="btn-hero-primary">
                    <i class="bi bi-controller"></i> Join as Player
                </a>
                <a href="{{ route('register') }}?role=organizer" class="btn-hero-secondary">
                    <i class="bi bi-trophy"></i> Become an Organizer
                </a>
            </div>
        </div>
    </div>
</section>

{{-- ── Footer ── --}}
<footer>
    <div class="container">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="footer-brand">Tourna<span>X</span></div>
            <div class="footer-links d-flex gap-3">
                <a href="#features">Features</a>
                <a href="#how-it-works">How It Works</a>
                <a href="{{ route('login') }}">Login</a>
                <a href="{{ route('register') }}">Register</a>
            </div>
            <div class="footer-copy">© {{ date('Y') }} TournaX. All rights reserved.</div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
