<aside id="sidebar">
    <div class="sidebar-brand">
        <a href="{{ url('/') }}" class="text-decoration-none">Tourna<span>X</span></a>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section">Main</div>
        <a href="{{ url('/dashboard') }}" class="{{ request()->is('dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        @canany(['tournaments.view'])
        <div class="nav-section">Master Data</div>
        @can('tournaments.view')
        <a href="{{ url('/games') }}" class="{{ request()->is('games*') ? 'active' : '' }}">
            <i class="bi bi-controller"></i> Games
        </a>
        @endcan
        @endcanany

        @canany(['roles.view', 'permissions.view'])
        <div class="nav-section">Access Control</div>
        @can('roles.view')
        <a href="{{ url('/roles') }}" class="{{ request()->is('roles*') ? 'active' : '' }}">
            <i class="bi bi-shield-lock"></i> Roles
        </a>
        @endcan
        @can('permissions.view')
        <a href="{{ url('/permissions') }}" class="{{ request()->is('permissions*') ? 'active' : '' }}">
            <i class="bi bi-key"></i> Permissions
        </a>
        @endcan
        @endcanany

        @canany(['subscriptions.view'])
        <div class="nav-section">Subscriptions</div>
        @can('subscriptions.view')
        <a href="{{ url('/subscription-plans') }}" class="{{ request()->is('subscription-plans*') ? 'active' : '' }}">
            <i class="bi bi-layers"></i> Plans
        </a>
        <a href="{{ url('/subscription-features') }}" class="{{ request()->is('subscription-features*') ? 'active' : '' }}">
            <i class="bi bi-toggles"></i> Features
        </a>
        @endcan
        @endcanany

        @canany(['widgets.view'])
        <div class="nav-section">Design CMS</div>
        @can('widgets.view')
        <a href="{{ route('admin.widgets.index') }}" class="{{ request()->is('admin/widgets') ? 'active' : '' }}">
            <i class="bi bi-palette"></i> Widget List
        </a>
        @endcan
        @can('widgets.create')
        <a href="{{ route('admin.widgets.create') }}" class="{{ request()->is('admin/widgets/create') ? 'active' : '' }}">
            <i class="bi bi-plus-square"></i> Create Widget
        </a>
        @endcan
        @endcanany

        @canany(['users.view', 'support.view'])
        <div class="nav-section">Management</div>
        @can('users.view')
        <a href="{{ url('/users') }}" class="{{ request()->is('users') ? 'active' : '' }}">
            <i class="bi bi-people"></i> Users
        </a>
        <a href="{{ url('/users/roles') }}" class="{{ request()->is('users/roles*') ? 'active' : '' }}">
            <i class="bi bi-person-badge"></i> User Roles
        </a>
        @endcan
        @can('support.view')
        <a href="{{ url('/support') }}" class="{{ request()->is('support*') ? 'active' : '' }}">
            <i class="bi bi-headset"></i> Support Tickets
        </a>
        @endcan
        @endcanany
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
