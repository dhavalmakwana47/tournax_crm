<aside id="sidebar">
    <div class="sidebar-brand">
        <a href="{{ url('/') }}" class="text-decoration-none">Tourna<span>X</span></a>
    </div>

    <nav class="sidebar-nav" id="sidebarAccordion">
        <div class="nav-section">Overview</div>
        <a href="{{ url('/dashboard') }}" class="{{ request()->is('dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        @can('tournaments.view')
        <a href="{{ route('admin.tournaments.index') }}" class="{{ request()->routeIs('admin.tournaments.*') ? 'active' : '' }}">
            <i class="bi bi-trophy"></i> Tournaments
        </a>
        <a href="{{ route('admin.scrims.index') }}" class="{{ request()->routeIs('admin.scrims.*') ? 'active' : '' }}">
            <i class="bi bi-controller"></i> Scrims
        </a>
        @endcan

        @canany(['tournaments.view', 'templates.view'])
        @php
            $masterDataOpen = request()->is('games*') || request()->is('templates*');
        @endphp
        <button
            type="button"
            class="sidebar-master-btn {{ $masterDataOpen ? 'active-group' : '' }}"
            data-bs-toggle="collapse"
            data-bs-target="#menuMasterData"
            aria-expanded="{{ $masterDataOpen ? 'true' : 'false' }}"
            aria-controls="menuMasterData"
        >
            <span class="sidebar-master-left">
                <i class="bi bi-database"></i>
                <span>Master Data</span>
            </span>
            <i class="bi bi-chevron-down sidebar-chevron"></i>
        </button>
        <div id="menuMasterData" class="collapse {{ $masterDataOpen ? 'show' : '' }}" data-bs-parent="#sidebarAccordion">
            <div class="sidebar-submenu">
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
            </div>
        </div>
        @endcanany

        @canany(['roles.view', 'permissions.view'])
        @php
            $accessControlOpen = request()->is('roles*') || request()->is('permissions*');
        @endphp
        <button
            type="button"
            class="sidebar-master-btn {{ $accessControlOpen ? 'active-group' : '' }}"
            data-bs-toggle="collapse"
            data-bs-target="#menuAccessControl"
            aria-expanded="{{ $accessControlOpen ? 'true' : 'false' }}"
            aria-controls="menuAccessControl"
        >
            <span class="sidebar-master-left">
                <i class="bi bi-shield-lock"></i>
                <span>Access Control</span>
            </span>
            <i class="bi bi-chevron-down sidebar-chevron"></i>
        </button>
        <div id="menuAccessControl" class="collapse {{ $accessControlOpen ? 'show' : '' }}" data-bs-parent="#sidebarAccordion">
            <div class="sidebar-submenu">
                @can('roles.view')
                <a href="{{ url('/roles') }}" class="{{ request()->is('roles*') ? 'active' : '' }}">
                    <i class="bi bi-shield-check"></i> Roles
                </a>
                @endcan
                @can('permissions.view')
                <a href="{{ url('/permissions') }}" class="{{ request()->is('permissions*') ? 'active' : '' }}">
                    <i class="bi bi-key"></i> Permissions
                </a>
                @endcan
            </div>
        </div>
        @endcanany

        @canany(['subscriptions.view'])
        @php
            $subscriptionsOpen = request()->routeIs('admin.subscriptions.*')
                || request()->is('subscription-plans*')
                || request()->is('subscription-features*');
        @endphp
        <button
            type="button"
            class="sidebar-master-btn {{ $subscriptionsOpen ? 'active-group' : '' }}"
            data-bs-toggle="collapse"
            data-bs-target="#menuSubscriptions"
            aria-expanded="{{ $subscriptionsOpen ? 'true' : 'false' }}"
            aria-controls="menuSubscriptions"
        >
            <span class="sidebar-master-left">
                <i class="bi bi-credit-card"></i>
                <span>Subscriptions</span>
            </span>
            <i class="bi bi-chevron-down sidebar-chevron"></i>
        </button>
        <div id="menuSubscriptions" class="collapse {{ $subscriptionsOpen ? 'show' : '' }}" data-bs-parent="#sidebarAccordion">
            <div class="sidebar-submenu">
                <a href="{{ route('admin.subscriptions.index') }}" class="{{ request()->routeIs('admin.subscriptions.*') ? 'active' : '' }}">
                    <i class="bi bi-receipt-cutoff"></i> Purchased Plans
                </a>
                <a href="{{ url('/subscription-plans') }}" class="{{ request()->is('subscription-plans*') ? 'active' : '' }}">
                    <i class="bi bi-layers"></i> Plans
                </a>
                <a href="{{ url('/subscription-features') }}" class="{{ request()->is('subscription-features*') ? 'active' : '' }}">
                    <i class="bi bi-toggles"></i> Features
                </a>
            </div>
        </div>
        @endcanany

        @canany(['users.view', 'support.view'])
        @php
            $managementOpen = request()->is('users*') || request()->is('support*');
        @endphp
        <button
            type="button"
            class="sidebar-master-btn {{ $managementOpen ? 'active-group' : '' }}"
            data-bs-toggle="collapse"
            data-bs-target="#menuManagement"
            aria-expanded="{{ $managementOpen ? 'true' : 'false' }}"
            aria-controls="menuManagement"
        >
            <span class="sidebar-master-left">
                <i class="bi bi-people"></i>
                <span>Management</span>
            </span>
            <i class="bi bi-chevron-down sidebar-chevron"></i>
        </button>
        <div id="menuManagement" class="collapse {{ $managementOpen ? 'show' : '' }}" data-bs-parent="#sidebarAccordion">
            <div class="sidebar-submenu">
                @can('users.view')
                <a href="{{ url('/users') }}" class="{{ request()->is('users') ? 'active' : '' }}">
                    <i class="bi bi-person-lines-fill"></i> Users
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
            </div>
        </div>
        @endcanany

        @hasanyrole([\App\Enums\RoleEnum::SuperAdmin->value, \App\Enums\RoleEnum::Admin->value])
        @php
            $editorialOpen = request()->is('admin/blog*');
            $systemOpen = request()->routeIs('admin.ai-usage.*')
                || request()->routeIs('admin.app-logs.*')
                || request()->routeIs('admin.settings.notifications*')
                || request()->is('commands*');
        @endphp
        <button
            type="button"
            class="sidebar-master-btn {{ $editorialOpen ? 'active-group' : '' }}"
            data-bs-toggle="collapse"
            data-bs-target="#menuEditorial"
            aria-expanded="{{ $editorialOpen ? 'true' : 'false' }}"
            aria-controls="menuEditorial"
        >
            <span class="sidebar-master-left">
                <i class="bi bi-newspaper"></i>
                <span>Editorial</span>
            </span>
            <i class="bi bi-chevron-down sidebar-chevron"></i>
        </button>
        <div id="menuEditorial" class="collapse {{ $editorialOpen ? 'show' : '' }}" data-bs-parent="#sidebarAccordion">
            <div class="sidebar-submenu">
                <a href="{{ route('admin.blog.index') }}" class="{{ request()->is('admin/blog*') && !request()->is('admin/blog/categories*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-richtext"></i> Blog &amp; News
                </a>
                <a href="{{ route('admin.blog.categories') }}" class="{{ request()->is('admin/blog/categories*') ? 'active' : '' }}">
                    <i class="bi bi-folder2-open"></i> Blog Categories
                </a>
            </div>
        </div>

        <button
            type="button"
            class="sidebar-master-btn {{ $systemOpen ? 'active-group' : '' }}"
            data-bs-toggle="collapse"
            data-bs-target="#menuSystem"
            aria-expanded="{{ $systemOpen ? 'true' : 'false' }}"
            aria-controls="menuSystem"
        >
            <span class="sidebar-master-left">
                <i class="bi bi-gear"></i>
                <span>System</span>
            </span>
            <i class="bi bi-chevron-down sidebar-chevron"></i>
        </button>
        <div id="menuSystem" class="collapse {{ $systemOpen ? 'show' : '' }}" data-bs-parent="#sidebarAccordion">
            <div class="sidebar-submenu">
                <a href="{{ route('admin.ai-usage.index') }}" class="{{ request()->routeIs('admin.ai-usage.*') ? 'active' : '' }}">
                    <i class="bi bi-cpu"></i> AI OCR Usage
                </a>
                <a href="{{ route('admin.app-logs.index') }}" class="{{ request()->routeIs('admin.app-logs.*') ? 'active' : '' }}">
                    <i class="bi bi-phone"></i> Mobile App Logs
                </a>
                <a href="{{ route('admin.settings.notifications') }}" class="{{ request()->routeIs('admin.settings.notifications*') ? 'active' : '' }}">
                    <i class="bi bi-broadcast-pin"></i> Push Notifications
                </a>
                <a href="{{ route('commands.index') }}" class="{{ request()->is('commands*') ? 'active' : '' }}">
                    <i class="bi bi-terminal"></i> Commands
                </a>
            </div>
        </div>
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
