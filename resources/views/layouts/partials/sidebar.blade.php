<aside id="sidebar">
    <div class="sidebar-brand">
        <a href="{{ url('/') }}" class="text-decoration-none">Tourna<span>X</span></a>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section">Main</div>
        <a href="{{ url('/dashboard') }}" class="{{ request()->is('dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        @can('tournaments.view')
        <div class="nav-section">Tournaments</div>
        <a href="{{ route('admin.tournaments.index') }}" class="{{ request()->routeIs('admin.tournaments.*') ? 'active' : '' }}">
            <i class="bi bi-trophy"></i> Tournaments
        </a>
        @endcan

        @canany(['tournaments.view', 'templates.view'])
        <div class="nav-section">Master Data</div>
        @can('tournaments.view')
        <a href="{{ url('/games') }}" class="{{ request()->is('games*') ? 'active' : '' }}">
            <i class="bi bi-controller"></i> Games
        </a>
        @endcan
        @can('templates.view')
        <a href="{{ url('/templates') }}" class="{{ request()->is('templates*') ? 'active' : '' }}">
            <i class="bi bi-layout-text-window"></i> Templates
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
        <a href="{{ route('admin.subscriptions.index') }}" class="{{ request()->routeIs('admin.subscriptions.*') ? 'active' : '' }}">
            <i class="bi bi-receipt-cutoff"></i> Purchased Plans
        </a>
        <a href="{{ url('/subscription-plans') }}" class="{{ request()->is('subscription-plans*') ? 'active' : '' }}">
            <i class="bi bi-layers"></i> Plans
        </a>
        <a href="{{ url('/subscription-features') }}" class="{{ request()->is('subscription-features*') ? 'active' : '' }}">
            <i class="bi bi-toggles"></i> Features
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

        @hasanyrole([\App\Enums\RoleEnum::SuperAdmin->value, \App\Enums\RoleEnum::Admin->value])
        <div class="nav-section">Editorial</div>
        <a href="{{ route('admin.blog.index') }}" class="{{ request()->is('admin/blog*') && !request()->is('admin/blog/categories*') ? 'active' : '' }}">
            <i class="bi bi-newspaper"></i> Blog &amp; News
        </a>
        <a href="{{ route('admin.blog.categories') }}" class="{{ request()->is('admin/blog/categories*') ? 'active' : '' }}">
            <i class="bi bi-folder2-open"></i> Blog Categories
        </a>

        <div class="nav-section">System</div>
        <a href="{{ route('admin.ai-usage.index') }}" class="{{ request()->routeIs('admin.ai-usage.*') ? 'active' : '' }}">
            <i class="bi bi-cpu"></i> AI OCR Usage
        </a>
        <a href="{{ route('admin.settings.notifications') }}" class="{{ request()->routeIs('admin.settings.notifications*') ? 'active' : '' }}">
            <i class="bi bi-broadcast-pin"></i> Push Notifications
        </a>
        <a href="{{ route('commands.index') }}" class="{{ request()->is('commands*') ? 'active' : '' }}">
            <i class="bi bi-terminal"></i> Commands
        </a>
        @endhasanyrole
    </nav>

    <div class="sidebar-footer">
        @auth
            <a
                href="{{ route('admin.profile.edit') }}"
                class="sidebar-user text-decoration-none p-2 rounded {{ request()->routeIs('admin.profile.*') ? 'bg-dark border border-secondary' : '' }}"
                style="display:flex;align-items:center;gap:.625rem;transition:background .15s;"
                title="Edit Profile &amp; Password"
            >
                <div class="sidebar-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                <div class="sidebar-user-info" style="flex:1;min-width:0;">
                    <div class="sidebar-user-name">{{ auth()->user()->name }}</div>
                    <div class="sidebar-user-role">{{ ucfirst(auth()->user()->getRoleNames()->first() ?? 'user') }}</div>
                </div>
                <i class="bi bi-pencil-square text-secondary" style="font-size:.8rem;flex-shrink:0;"></i>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button type="submit" class="sidebar-logout">
                    <i class="bi bi-box-arrow-left"></i> Logout
                </button>
            </form>
        @endauth
    </div>
</aside>
