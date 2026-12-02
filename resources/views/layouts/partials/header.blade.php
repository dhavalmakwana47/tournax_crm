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
        @endauth
    </div>
</div>
