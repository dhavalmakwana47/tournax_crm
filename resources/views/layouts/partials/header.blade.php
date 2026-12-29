<div id="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle d-lg-none" onclick="openSidebar()">
            <i class="bi bi-list"></i>
        </button>
        <span class="topbar-title">@yield('title', 'Dashboard')</span>
    </div>
    <div class="d-flex align-items-center gap-3">
        <a href="{{ url('/') }}" class="topbar-link" title="Back to site">
            <i class="bi bi-house"></i>
        </a>
        @auth
            <a href="{{ route('admin.profile.edit') }}" class="topbar-user text-decoration-none" title="Edit Profile &amp; Password">
                <div class="topbar-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                <div class="d-none d-md-block">
                    <div class="topbar-user-name">{{ auth()->user()->name }}</div>
                    <div class="topbar-user-role">{{ ucfirst(auth()->user()->getRoleNames()->first() ?? 'user') }}</div>
                </div>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="d-lg-none m-0">
                @csrf
                <button
                    type="submit"
                    class="topbar-link border-0 bg-transparent text-danger"
                    title="Logout"
                    aria-label="Logout"
                >
                    <i class="bi bi-box-arrow-right"></i>
                </button>
            </form>
        @endauth
    </div>
</div>
