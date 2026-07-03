<aside id="sidebar">
    <div class="sidebar-brand">
        <a href="{{ url('/') }}" class="text-decoration-none">Tourna<span>X</span></a>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section">Main</div>
        <a href="{{ url('/dashboard') }}" class="{{ request()->is('dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        <div class="nav-section">Master Data</div>
        <a href="{{ url('/games') }}" class="{{ request()->is('games*') ? 'active' : '' }}">
            <i class="bi bi-controller"></i> Games
        </a>

        <div class="nav-section">Access Control</div>
        <a href="{{ url('/roles') }}" class="{{ request()->is('roles*') ? 'active' : '' }}">
            <i class="bi bi-shield-lock"></i> Roles
        </a>
        <a href="{{ url('/permissions') }}" class="{{ request()->is('permissions*') ? 'active' : '' }}">
            <i class="bi bi-key"></i> Permissions
        </a>

        <div class="nav-section">Subscriptions</div>
        <a href="{{ url('/subscription-plans') }}" class="{{ request()->is('subscription-plans*') ? 'active' : '' }}">
            <i class="bi bi-layers"></i> Plans
        </a>
        <a href="{{ url('/subscription-features') }}" class="{{ request()->is('subscription-features*') ? 'active' : '' }}">
            <i class="bi bi-toggles"></i> Features
        </a>

        <div class="nav-section">Management</div>
        <a href="{{ url('/users') }}" class="{{ request()->is('users') ? 'active' : '' }}">
            <i class="bi bi-people"></i> Users
        </a>
        <a href="{{ url('/users/roles') }}" class="{{ request()->is('users/roles*') ? 'active' : '' }}">
            <i class="bi bi-person-badge"></i> User Roles
        </a>
    </nav>

    <div class="sidebar-footer">
        @auth
            <div class="sidebar-user">
                <div class="sidebar-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                <div class="sidebar-user-info">
                    <div class="sidebar-user-name">{{ auth()->user()->name }}</div>
                    <div class="sidebar-user-role">{{ ucfirst(auth()->user()->getRoleNames()->first() ?? 'user') }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button type="submit" class="sidebar-logout">
                    <i class="bi bi-box-arrow-left"></i> Logout
                </button>
            </form>
        @endauth
    </div>
</aside>
