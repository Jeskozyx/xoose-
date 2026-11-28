@php
    $rawSupabaseUrl = trim((string) config('services.supabase.url', ''));
    $supabaseOrigin = ($rawSupabaseUrl !== '' && filter_var($rawSupabaseUrl, FILTER_VALIDATE_URL) !== false)
        ? (string) preg_replace('#/rest/v1/?$#i', '', rtrim($rawSupabaseUrl, '/'))
        : '';
    $supabaseKey = trim((string) config('services.supabase.key', ''));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="supabase-url" content="{{ $supabaseOrigin }}">
    <meta name="supabase-key" content="{{ $supabaseKey }}">

    <title>@yield('title', config('app.name', 'Xoose') . ' - Dashboard')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    @fonts

    <!-- Scripts & Styles via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body class="h-full bg-[#F5F7F9] text-[#11161C] font-sans antialiased">
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <div class="flex h-dvh min-h-dvh overflow-hidden bg-[#F5F7F9]">
        {{-- Sidebar Component (deteksi menu aktif ditangani otomatis di komponen sidebar) --}}
        <x-sidebar :active-key="$activeMenu ?? null" />

        {{-- Main Content --}}
        <main id="main-content" tabindex="-1" class="relative flex-1 flex flex-col min-w-0 h-full overflow-hidden bg-[#F5F7F9] focus:outline-none">
            {{-- Fallback trigger menu khusus halaman yang belum memiliki tombol toggle sendiri --}}
            <button
                type="button"
                id="shell-sidebar-fallback-btn"
                data-sidebar-toggle
                class="hidden fixed bottom-4 left-4 z-30 items-center gap-2 min-h-[44px] px-3.5 rounded-xl border border-[#7C8794] bg-white text-[#11161C] text-[13px] font-semibold shadow-md hover:bg-[#F6F8FA] active:bg-[#E8EDF2] transition-colors"
                aria-label="Buka menu navigasi"
                aria-controls="app-sidebar"
                aria-expanded="false"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="16" rx="2.5"/>
                    <line x1="9" y1="4" x2="9" y2="20"/>
                </svg>
                <span>Menu</span>
            </button>

            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
