<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TournaX – @yield('title', 'Dashboard')</title>
    @include('layouts.partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css" rel="stylesheet">
    @stack('styles')
</head>
<body>

{{-- Sidebar overlay for mobile --}}
<div id="sidebarOverlay" onclick="closeSidebar()"></div>

@include('layouts.partials.sidebar')

<div id="main">
    @include('layouts.partials.header')

    <div class="content-area">
        {{-- Breadcrumb --}}
        @hasSection('breadcrumb')
        <nav class="tx-breadcrumb mb-3">
            @yield('breadcrumb')
        </nav>
        @endif

        {{-- Flash messages --}}
        @if(session('success'))
        <div class="tx-alert tx-alert-success mb-4">
            <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
        </div>
        @endif
        @if(session('error'))
        <div class="tx-alert tx-alert-danger mb-4">
            <i class="bi bi-exclamation-circle-fill"></i> {{ session('error') }}
        </div>
        @endif

        @yield('content')
    </div>

    @include('layouts.partials.footer')
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
    function openSidebar()  {
        document.getElementById('sidebar').classList.add('open');
        document.getElementById('sidebarOverlay').classList.add('show');
        document.body.classList.add('sidebar-open');
    }
    function closeSidebar() {
        document.getElementById('sidebar').classList.remove('open');
        document.getElementById('sidebarOverlay').classList.remove('show');
        document.body.classList.remove('sidebar-open');
    }

    // Auto-dismiss alerts
    document.querySelectorAll('.tx-alert').forEach(el => setTimeout(() => el.style.opacity = '0', 4000));

    // Set CSRF for all fetch calls
    window.csrfToken = document.querySelector('meta[name="csrf-token"]').content;
</script>
@stack('scripts')
</body>
</html>
