@php
    // Satu sumber data akun untuk topbar, sidebar, dan halaman.
    $me = auth()->user();
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') — Nutrisia SPK · Operator</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="h-full font-sans" x-data="{ sidebarOpen: false, collapsed: false }">
    <div class="min-h-full">
        {{-- Sidebar desktop --}}
        <aside class="fixed inset-y-0 left-0 z-40 hidden lg:block transition-[width] duration-200"
               :class="collapsed ? 'w-20' : 'w-64'">
            @include('partials.operator.sidebar')
        </aside>

        {{-- Sidebar mobile --}}
        <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-50 lg:hidden">
            <div x-show="sidebarOpen" x-transition.opacity class="absolute inset-0 bg-brand-950/50" x-on:click="sidebarOpen=false"></div>
            <aside x-show="sidebarOpen" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
                   class="absolute inset-y-0 left-0 w-64 transition">
                @include('partials.operator.sidebar')
            </aside>
        </div>

        {{-- Konten --}}
        <div class="transition-[padding] duration-200" :class="collapsed ? 'lg:pl-20' : 'lg:pl-64'">
            @include('partials.operator.topbar', ['pageTitle' => $pageTitle ?? ($title ?? 'Dashboard')])
            <main class="p-4 sm:p-6 lg:p-8">
                <div class="mx-auto max-w-7xl">
                    @include('partials.flash')
                    @yield('content')
                </div>
            </main>
        </div>
    </div>
</body>
</html>
