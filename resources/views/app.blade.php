<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if(request()->routeIs('obs.*')) style="background: transparent !important;" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TournaX</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Scripts and Styles -->
    @vite(['resources/js/app.js', 'resources/css/app.css'])
    @inertiaHead
</head>
<body
    @if(request()->routeIs('obs.*'))
        class="bg-transparent text-slate-100 font-sans antialiased" style="background: transparent !important;"
    @else
        class="bg-slate-950 text-slate-100 font-sans antialiased selection:bg-orange-500 selection:text-white"
    @endif
>
    @inertia
</body>
</html>
