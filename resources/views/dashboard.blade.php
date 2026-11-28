{{--
    ==========================================================================
    Halaman Dashboard Operasional Xoose Control Plane
    Path: resources/views/dashboard.blade.php
    Extends: layouts.app (otomatis memuat <x-sidebar />)
    ==========================================================================
--}}

@extends('layouts.app')

@section('title', config('app.name', 'Xoose') . ' - Overview')

@php
    $activeMenu = 'dashboard';
    $folders = $folders ?? [];
    $recentProjects = $recentProjects ?? collect();
    $recentDevices = $recentDevices ?? collect();

    $computedWithCaptures = collect($folders)->filter(fn ($f) => (int) ($f['items'] ?? 0) > 0)->count();
    $computedTotalScreenshots = collect($folders)->sum(fn ($f) => (int) ($f['items'] ?? 0));

    $metrics = array_merge([
        'folders_count'               => count($folders),
        'folders_with_captures_count' => $computedWithCaptures,
        'empty_folders_count'         => max(0, count($folders) - $computedWithCaptures),
        'total_screenshots'           => $computedTotalScreenshots,
        'projects_count'              => 0,
        'built_projects_count'        => 0,
        'managed_apps_count'          => 0,
        'devices_count'               => 0,
        'online_devices_count'        => 0,
        'offline_devices_count'       => 0,
        'pending_commands_count'      => 0,
    ], $metrics ?? []);

    $ecosystem = array_merge([
        'supabase_host'       => 'Belum dikonfigurasi',
        'supabase_base_url'   => '',
        'supabase_configured' => false,
        'supabase_connected'  => false,
        'supabase_status'     => 'offline',
        'supabase_error'      => null,
        'template_ready'      => false,
        'engine_ready'        => false,
    ], $ecosystem ?? []);

    $supabaseStatus = $ecosystem['supabase_status'];
    $supabaseConnected = (bool) $ecosystem['supabase_connected'];
    $supabaseConfigured = (bool) $ecosystem['supabase_configured'];

    $pillStyle = match ($supabaseStatus) {
        'online'       => 'bg-[#ECF7F1] border-[#A7D9BF] text-[#0D5636]',
        'unconfigured' => 'bg-[#FEF7E6] border-[#E7C87E] text-[#8A4B08]',
        default        => 'bg-[#FFF1F4] border-[#F2B6C6] text-[#B5143E]',
    };
    $pillDotStyle = match ($supabaseStatus) {
        'online'       => 'bg-[#127448]',
        'unconfigured' => 'bg-[#8A4B08]',
        default        => 'bg-[#B5143E]',
    };
    $pillDesktopLabel = match ($supabaseStatus) {
        'online'       => 'Supabase Aktif',
        'unconfigured' => 'Belum Terkonfigurasi',
        default        => 'Supabase Offline',
    };
    $pillMobileLabel = match ($supabaseStatus) {
        'online'       => 'Aktif',
        'unconfigured' => 'Setup',
        default        => 'Offline',
    };

    $hour = (int) now()->format('G');
    $greeting = match (true) {
        $hour >= 4 && $hour < 11  => 'Selamat pagi',
        $hour >= 11 && $hour < 15 => 'Selamat siang',
        $hour >= 15 && $hour < 18 => 'Selamat sore',
        default                   => 'Selamat malam',
    };

    $indonesianDays = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $indonesianMonths = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $todayFormatted = $indonesianDays[(int) now()->format('w')] . ', ' . now()->format('j') . ' ' . $indonesianMonths[(int) now()->format('n')] . ' ' . now()->format('Y');
@endphp

@section('content')
    {{-- =====================================================================
         TOP BAR - Responsif (search mendapat baris penuh di mobile 390px+)
         ===================================================================== --}}
    <header class="shrink-0 bg-white/95 border-b border-[#E2E7EE] px-4 sm:px-6 lg:px-8 py-2.5 sm:py-3">
        <div class="max-w-[1360px] mx-auto flex flex-wrap lg:flex-nowrap items-center justify-between gap-2.5 lg:gap-4">
            {{-- Trigger Sidebar: Menu berlabel di mobile/tablet, Reopen di desktop hanya saat sidebar collapse --}}
            <button
                type="button"
                data-sidebar-toggle
                data-sidebar-reopen
                class="order-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] lg:min-h-[40px] px-2.5 sm:px-3 rounded-xl border border-[#7C8794] bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] text-[#11161C] text-[13px] font-semibold transition-colors shrink-0"
                aria-label="Buka atau sembunyikan menu navigasi"
                aria-controls="app-sidebar"
                aria-expanded="false"
                title="Tampilkan / sembunyikan sidebar (Ctrl+B)"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="16" rx="2.5"/>
                    <line x1="9" y1="4" x2="9" y2="20"/>
                </svg>
                <span class="lg:hidden">Menu</span>
            </button>

            {{-- Kotak Pencarian Global (Baris penuh di mobile & tablet, sejajar rapi di lg+) --}}
            <div class="order-3 lg:order-2 w-full lg:flex-1 lg:max-w-[460px]">
                <label for="dashboard-search-input" class="sr-only">Cari folder pengguna, proyek, atau perangkat</label>
                <div class="relative flex items-center w-full min-h-[44px] lg:min-h-[40px] rounded-xl bg-[#F6F8FA] border border-[#7C8794] px-3 gap-2 focus-within:bg-white focus-within:border-[#146C43] focus-within:outline-2 focus-within:outline-[#146C43] focus-within:outline-offset-2 transition-all">
                    <svg class="w-4 h-4 text-[#525D6B] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/>
                        <path d="M20 20L16.2 16.2"/>
                    </svg>
                    <input
                        id="dashboard-search-input"
                        type="text"
                        placeholder="Cari folder pengguna, proyek, atau perangkat..."
                        autocomplete="off"
                        class="w-full min-w-0 min-h-[44px] lg:min-h-[40px] py-2 bg-transparent text-[13.5px] text-[#11161C] placeholder-[#525D6B] focus:outline-none"
                    />
                    <button
                        type="button"
                        id="dashboard-search-clear-btn"
                        class="hidden items-center justify-center w-11 h-11 lg:w-8 lg:h-8 -mr-2 lg:mr-0 rounded-lg text-[#525D6B] hover:text-[#11161C] hover:bg-[#E8EDF2] transition-colors shrink-0"
                        aria-label="Hapus kata pencarian"
                    >
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                            <path d="M18 6L6 18M6 6l12 12"/>
                        </svg>
                    </button>
                    <span class="hidden sm:inline-flex items-center shrink-0 select-none" aria-hidden="true">
                        <kbd class="inline-flex items-center justify-center px-1.5 h-[22px] rounded-md bg-white border border-[#CBD3DD] font-mono text-[11px] font-medium text-[#46505C]">Ctrl K</kbd>
                    </span>
                </div>
            </div>

            {{-- Status Supabase + Aksi Cepat --}}
            <div class="order-2 lg:order-3 flex items-center gap-1.5 sm:gap-2 shrink-0">
                <div
                    id="dashboard-realtime-pill"
                    class="inline-flex items-center gap-1.5 sm:gap-2 min-h-[44px] lg:min-h-[40px] px-2.5 sm:px-3 rounded-xl border text-[12px] sm:text-[12.5px] font-semibold transition-colors {{ $pillStyle }}"
                    title="Status koneksi sinkronisasi Supabase"
                >
                    <span id="realtime-dot" class="w-2 h-2 rounded-full shrink-0 {{ $pillDotStyle }}" aria-hidden="true"></span>
                    <span id="realtime-label" class="hidden sm:inline">{{ $pillDesktopLabel }}</span>
                    <span id="realtime-label-mobile" class="sm:hidden">{{ $pillMobileLabel }}</span>
                </div>

                <button
                    type="button"
                    id="open-new-folder-modal-btn"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] min-w-[44px] lg:min-h-[40px] px-2.5 sm:px-3.5 rounded-xl border border-[#7C8794] bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] text-[#11161C] text-[13px] font-semibold transition-colors"
                    aria-label="Tambah folder baru"
                >
                    <svg class="w-4 h-4 text-[#146C43] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                    <span class="hidden sm:inline">Folder</span>
                </button>

                <a
                    href="{{ route('builder.projects.create') }}"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] lg:min-h-[40px] px-3 sm:px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                >
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                    <span>Proyek<span class="hidden sm:inline"> Baru</span></span>
                </a>
            </div>
        </div>
    </header>

    {{-- =====================================================================
         MAIN OPERATIONAL WORKSPACE (Kanvas Emerald Studio & Mudah Dipindai)
         ===================================================================== --}}
    <div
        class="flex-1 overflow-y-auto bg-[#F5F7F9]"
        data-live-sync
        data-live-endpoint="{{ route('live-sync.revision') }}"
        data-live-channel="dashboard"
    >
        <div class="max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8">

            {{-- Banner Peringatan Jujur jika Supabase Offline / Belum Dikonfigurasi (R-27) --}}
            @if (! $supabaseConnected)
                @php
                    $isUnconfigured = $supabaseStatus === 'unconfigured';
                @endphp
                <div
                    id="supabase-status-banner"
                    role="alert"
                    class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-2xl border p-4 sm:px-5 {{ $isUnconfigured ? 'bg-[#FEF7E6] border-[#E7C87E] text-[#7A4106]' : 'bg-[#FFF1F4] border-[#F2B6C6] text-[#8F0F32]' }}"
                >
                    <div class="flex items-start gap-3 min-w-0">
                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl shrink-0 {{ $isUnconfigured ? 'bg-white/85 text-[#8A4B08]' : 'bg-white/85 text-[#B5143E]' }}" aria-hidden="true">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="8" x2="12" y2="12"/>
                                <line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[14px] font-semibold leading-snug">
                                {{ $isUnconfigured ? 'Integrasi Supabase belum dikonfigurasi' : 'Koneksi ke Supabase sedang terganggu' }}
                            </p>
                            <p class="text-[13px] mt-0.5 leading-relaxed">
                                {{ $ecosystem['supabase_error'] ?? 'Daftar folder tangkapan belum dapat dimuat saat ini.' }}
                                Data App Builder dan Remote Control lokal tetap berfungsi normal.
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        data-retry-page
                        class="inline-flex items-center justify-center gap-2 shrink-0 min-h-[44px] sm:min-h-[40px] px-4 rounded-xl bg-white border {{ $isUnconfigured ? 'border-[#A65F0A] text-[#7A4106] hover:bg-[#FFFDF5]' : 'border-[#C9244F] text-[#8F0F32] hover:bg-[#FFF7F9]' }} text-[13px] font-semibold transition-colors"
                    >
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="23 4 23 10 17 10"/>
                            <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
                        </svg>
                        <span>Muat Ulang</span>
                    </button>
                </div>
            @endif

            {{-- Contextual Page Header --}}
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div>
                    <p class="text-[13px] font-semibold text-[#146C43]">
                        {{ $greeting }}@auth, {{ auth()->user()->name }}@endauth
                    </p>
                    <h1 class="text-[26px] sm:text-[30px] font-bold tracking-[-0.025em] text-[#11161C] leading-tight mt-0.5">
                        Overview
                    </h1>
                    <p class="text-[14px] text-[#46505C] mt-1 max-w-2xl leading-relaxed">
                        Pantau folder tangkapan pengguna, perkembangan proyek App Builder, dan kesiapan perangkat LoveYou dari satu ruang kerja.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 self-start sm:self-end">
                    <x-live-sync-badge :compact="true" />

                    <div class="inline-flex items-center gap-2 text-[12.5px] font-medium text-[#46505C] px-3.5 py-2 rounded-xl bg-white border border-[#E2E7EE]">
                        <svg class="w-4 h-4 text-[#146C43] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                            <line x1="16" y1="2" x2="16" y2="6"/>
                            <line x1="8" y1="2" x2="8" y2="6"/>
                            <line x1="3" y1="10" x2="21" y2="10"/>
                        </svg>
                        <span>{{ $todayFormatted }}</span>
                    </div>
                </div>
            </div>

            {{-- Ringkasan Operasional Interaktif (Bukan Kotak Statis Kaku) --}}
            <section aria-label="Ringkasan operasional">
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    {{-- Metrik 1: User Folders (Featured Botanical Forest Emerald Spotlight) --}}
                    <button
                        type="button"
                        data-quick-filter="all"
                        class="dashboard-card-interactive group text-left rounded-2xl border border-[#0E5636] bg-gradient-to-br from-[#0B4A2E] via-[#136942] to-[#17774B] hover:from-[#093E26] hover:via-[#105D3A] hover:to-[#146C43] p-5 text-white shadow-[0_10px_26px_-14px_rgba(14,86,54,0.45)] hover:shadow-[0_14px_30px_-12px_rgba(14,86,54,0.55)]"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-semibold text-[#E4F5EC]">User Folders</span>
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-white text-[#0E5636] shadow-[0_2px_6px_rgba(11,74,46,0.22)]" aria-hidden="true">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                                </svg>
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span id="metric-folders-count" class="text-[28px] font-bold tracking-[-0.025em] text-white tabular-nums leading-none">
                                {{ $metrics['folders_count'] }}
                            </span>
                            <span class="text-[12.5px] font-medium text-[#DCF2E6]">folder terdaftar</span>
                        </div>
                        <p id="metric-folders-summary" class="mt-2.5 text-[12.5px] text-[#E4F5EC] group-hover:text-white transition-colors">
                            {{ $metrics['folders_with_captures_count'] }} berisi tangkapan
                        </p>
                    </button>

                    {{-- Metrik 2: Total Tangkapan (klik buka galeri /folders) --}}
                    <a
                        href="{{ route('folders.index') }}"
                        class="dashboard-card-interactive group block rounded-2xl border border-[#E2E7EE] bg-white p-5 shadow-[0_1px_2px_rgba(17,22,28,0.03)] hover:border-[#146C43]/65 hover:shadow-[0_10px_24px_-14px_rgba(17,22,28,0.18)] no-underline text-inherit"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-semibold text-[#46505C]">Total Tangkapan</span>
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#EEF4FA] text-[#1E4E79] border border-[#D4E3F1]" aria-hidden="true">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="3" width="18" height="18" rx="2.5"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <polyline points="21 15 16 10 5 21"/>
                                </svg>
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span id="metric-captures-count" class="text-[28px] font-bold tracking-[-0.025em] text-[#11161C] tabular-nums leading-none">
                                {{ number_format($metrics['total_screenshots'], 0, ',', '.') }}
                            </span>
                            <span class="text-[12.5px] font-medium text-[#525D6B]">berkas layar</span>
                        </div>
                        <p class="mt-2.5 text-[12.5px] text-[#525D6B] group-hover:text-[#146C43] transition-colors">
                            Buka galeri tangkapan layar
                        </p>
                    </a>

                    {{-- Metrik 3: Proyek Builder (klik buka /builder/projects) --}}
                    <a
                        href="{{ route('builder.projects.index') }}"
                        data-live-region="dashboard-kpi-builder"
                        class="dashboard-card-interactive group block rounded-2xl border border-[#E2E7EE] bg-white p-5 shadow-[0_1px_2px_rgba(17,22,28,0.03)] hover:border-[#146C43]/65 hover:shadow-[0_10px_24px_-14px_rgba(17,22,28,0.18)] no-underline text-inherit"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-semibold text-[#46505C]">Proyek Builder</span>
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#ECF7F1] text-[#0D5636] border border-[#CBE7D8]" aria-hidden="true">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                                    <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                                    <line x1="12" y1="22.08" x2="12" y2="12"/>
                                </svg>
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-[28px] font-bold tracking-[-0.025em] text-[#11161C] tabular-nums leading-none">
                                {{ $metrics['projects_count'] }}
                            </span>
                            <span class="text-[12.5px] font-medium text-[#525D6B]">proyek LoveYou</span>
                        </div>
                        <p class="mt-2.5 text-[12.5px] text-[#525D6B] group-hover:text-[#146C43] transition-colors tabular-nums">
                            {{ $metrics['built_projects_count'] }} paket selesai di-build
                        </p>
                    </a>

                    {{-- Metrik 4: Perangkat Remote (klik buka /remote/devices atau /login) --}}
                    <a
                        href="{{ auth()->check() ? route('remote.devices.index') : route('login') }}"
                        data-live-region="dashboard-kpi-remote"
                        class="dashboard-card-interactive group block rounded-2xl border border-[#E2E7EE] bg-white p-5 shadow-[0_1px_2px_rgba(17,22,28,0.03)] hover:border-[#146C43]/65 hover:shadow-[0_10px_24px_-14px_rgba(17,22,28,0.18)] no-underline text-inherit"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-semibold text-[#46505C]">Perangkat Remote</span>
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#F1F4F8] text-[#11161C] border border-[#DCE2EA]" aria-hidden="true">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="2" y="3" width="20" height="14" rx="2.5"/>
                                    <line x1="8" y1="21" x2="16" y2="21"/>
                                    <line x1="12" y1="17" x2="12" y2="21"/>
                                </svg>
                            </span>
                        </div>

                        @auth
                            <div class="mt-3 flex items-baseline gap-2 flex-wrap">
                                <span class="text-[28px] font-bold tracking-[-0.025em] text-[#11161C] tabular-nums leading-none">
                                    {{ $metrics['online_devices_count'] }}
                                </span>
                                <span class="text-[12.5px] font-medium text-[#525D6B] tabular-nums">
                                    dari {{ $metrics['devices_count'] }} online
                                </span>
                            </div>
                            <div class="mt-2.5 flex items-center justify-between gap-2">
                                @if ($metrics['pending_commands_count'] > 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#FEF7E6] border border-[#E7C87E] text-[#8A4B08] text-[11.5px] font-semibold tabular-nums">
                                        {{ $metrics['pending_commands_count'] }} perintah antre
                                    </span>
                                @else
                                    <span class="text-[12.5px] text-[#525D6B] group-hover:text-[#146C43] transition-colors tabular-nums">
                                        {{ $metrics['managed_apps_count'] }} aplikasi terkelola
                                    </span>
                                @endif
                            </div>
                        @else
                            <div class="mt-3 flex items-baseline gap-2">
                                <span class="text-[19px] font-bold tracking-[-0.015em] text-[#11161C] leading-none">
                                    Akses Admin
                                </span>
                            </div>
                            <p class="mt-3 text-[12.5px] font-semibold text-[#146C43] group-hover:underline underline-offset-4">
                                Masuk untuk pantau perangkat
                            </p>
                        @endauth
                    </a>
                </div>
            </section>

            {{-- Asymmetric Main Workspace: 8 cols User Folders + 4 cols Operations Rail --}}
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 sm:gap-7 items-start">

                {{-- =========================================================
                     KOLOM KIRI (8): SUPABASE USER FOLDERS
                     ========================================================= --}}
                <section id="folders-section" class="xl:col-span-8 space-y-4" aria-labelledby="folders-heading">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <h2 id="folders-heading" class="text-[17px] font-bold text-[#11161C] tracking-[-0.015em]">
                                User Folders
                            </h2>
                            <span id="folders-count" class="inline-flex items-center justify-center min-w-[26px] h-[24px] px-2 rounded-lg bg-[#E8EDF2] text-[#11161C] text-[12px] font-semibold tabular-nums">
                                {{ count($folders) }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            {{-- Accessible Segmented Filter Tabs --}}
                            <div
                                id="folder-filter-tablist"
                                class="inline-flex items-center p-1 rounded-xl bg-[#E8EDF2] border border-[#DCE3EB]"
                                role="tablist"
                                aria-label="Filter folder berdasarkan tangkapan"
                            >
                                <button
                                    type="button"
                                    role="tab"
                                    id="tab-filter-all"
                                    aria-selected="true"
                                    aria-controls="folders-panel"
                                    tabindex="0"
                                    data-folder-filter="all"
                                    class="folder-filter-tab min-h-[44px] sm:min-h-[34px] px-3.5 py-1.5 rounded-lg text-[12.5px] font-semibold bg-white text-[#11161C] shadow-[0_1px_3px_rgba(17,22,28,0.08)] transition-all"
                                >
                                    Semua
                                </button>
                                <button
                                    type="button"
                                    role="tab"
                                    id="tab-filter-with-items"
                                    aria-selected="false"
                                    aria-controls="folders-panel"
                                    tabindex="-1"
                                    data-folder-filter="with-items"
                                    class="folder-filter-tab min-h-[44px] sm:min-h-[34px] px-3.5 py-1.5 rounded-lg text-[12.5px] font-medium text-[#46505C] hover:text-[#11161C] transition-all"
                                >
                                    Ada Capture
                                </button>
                                <button
                                    type="button"
                                    role="tab"
                                    id="tab-filter-empty"
                                    aria-selected="false"
                                    aria-controls="folders-panel"
                                    tabindex="-1"
                                    data-folder-filter="empty"
                                    class="folder-filter-tab min-h-[44px] sm:min-h-[34px] px-3.5 py-1.5 rounded-lg text-[12.5px] font-medium text-[#46505C] hover:text-[#11161C] transition-all"
                                >
                                    Kosong
                                </button>
                            </div>

                            <a
                                href="{{ route('folders.index') }}"
                                class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[38px] px-3 rounded-xl text-[13px] font-semibold text-[#146C43] hover:bg-[#ECF7F1] transition-colors"
                            >
                                <span>Buka Galeri</span>
                                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 18l6-6-6-6"/>
                                </svg>
                            </a>
                        </div>
                    </div>

                    <div id="folders-panel" role="tabpanel" aria-labelledby="tab-filter-all">
                        {{-- Grid Folder (disembunyikan saat 0 folder agar tidak ada 2 kotak kosong bertumpuk) --}}
                        <div id="folders-grid" class="{{ count($folders) === 0 ? 'hidden' : 'grid' }} grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach ($folders as $folder)
                                <x-folder-card :folder="$folder" />
                            @endforeach

                            {{-- Slot Tambah Folder Baru --}}
                            <button
                                type="button"
                                id="new-folder-btn"
                                class="min-h-[132px] rounded-2xl border-2 border-dashed border-[#7C8794] bg-[#F8FAFC] hover:border-[#146C43] hover:bg-white flex flex-col items-center justify-center gap-2 p-5 text-[#46505C] hover:text-[#146C43] transition-all"
                                aria-label="Buat folder pengguna baru"
                            >
                                <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-white border border-[#DCE3EB] text-[#146C43]" aria-hidden="true">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                        <path d="M12 5v14M5 12h14"/>
                                    </svg>
                                </span>
                                <span class="text-[13px] font-semibold">Tambah Folder Baru</span>
                            </button>
                        </div>

                        {{-- Single Empty / Offline State saat 0 folder --}}
                        <div id="folders-empty-hint" class="{{ count($folders) === 0 ? '' : 'hidden' }} rounded-2xl border border-[#E2E7EE] bg-white p-8 sm:p-10 text-center">
                            @if (! $supabaseConnected)
                                <div class="w-12 h-12 mx-auto rounded-2xl bg-[#FFF1F4] text-[#B5143E] flex items-center justify-center mb-3.5" aria-hidden="true">
                                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                                        <line x1="12" y1="9" x2="12" y2="13"/>
                                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                                    </svg>
                                </div>
                                <h3 class="text-[16px] font-bold text-[#11161C]">
                                    Daftar folder belum dapat dimuat
                                </h3>
                                <p class="text-[13.5px] text-[#46505C] mt-1.5 max-w-md mx-auto leading-relaxed">
                                    {{ $ecosystem['supabase_error'] ?? 'Periksa konfigurasi atau jaringan Supabase, lalu muat ulang halaman ini.' }}
                                </p>
                                <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                                    <button
                                        type="button"
                                        data-retry-page
                                        class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13.5px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                                    >
                                        <span>Muat Ulang Data</span>
                                    </button>
                                </div>
                            @else
                                <div class="w-12 h-12 mx-auto rounded-2xl bg-[#ECF7F1] text-[#146C43] flex items-center justify-center mb-3.5" aria-hidden="true">
                                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                                        <line x1="12" y1="11" x2="12" y2="17"/>
                                        <line x1="9" y1="14" x2="15" y2="14"/>
                                    </svg>
                                </div>
                                <h3 class="text-[16px] font-bold text-[#11161C]">
                                    Belum ada folder pengguna
                                </h3>
                                <p class="text-[13.5px] text-[#46505C] mt-1.5 max-w-md mx-auto leading-relaxed">
                                    Folder akan dibuat otomatis saat klien LoveYou mengirim tangkapan pertama, atau Anda dapat menambahkan folder secara manual sekarang.
                                </p>
                                <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                                    <button
                                        type="button"
                                        id="empty-state-new-folder-btn"
                                        class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13.5px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                                    >
                                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                            <path d="M12 5v14M5 12h14"/>
                                        </svg>
                                        <span>Buat Folder Pertama</span>
                                    </button>
                                </div>
                            @endif
                        </div>

                        {{-- Empty state hasil pencarian / filter folder --}}
                        <div id="folders-no-match" class="hidden rounded-2xl border border-[#E2E7EE] bg-white p-8 text-center">
                            <p class="text-[15px] font-semibold text-[#11161C]">
                                Tidak ada folder yang cocok
                            </p>
                            <p class="text-[13px] text-[#46505C] mt-1">
                                Coba ubah kata kunci pencarian atau pilih tab filter lain.
                            </p>
                            <button
                                type="button"
                                id="clear-folder-search-btn"
                                class="mt-4 inline-flex items-center justify-center min-h-[44px] px-4 rounded-xl border border-[#7C8794] bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] text-[13px] font-semibold text-[#11161C] transition-colors"
                            >
                                Reset Pencarian & Filter
                            </button>
                        </div>
                    </div>
                </section>

                {{-- =========================================================
                     KOLOM KANAN (4): PANEL OPERASIONAL (BUILDER + REMOTE + SISTEM)
                     ========================================================= --}}
                <aside class="xl:col-span-4 space-y-5" aria-label="Panel operasional">

                    {{-- Panel 1: App Builder Projects --}}
                    <section data-live-region="dashboard-panel-builder" class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden" aria-labelledby="panel-builder-heading">
                        <div class="flex items-center justify-between gap-2 px-5 py-3.5 border-b border-[#EDF1F5]">
                            <div class="flex items-center gap-2.5">
                                <h2 id="panel-builder-heading" class="text-[15px] font-bold text-[#11161C]">
                                    App Builder
                                </h2>
                                <span class="inline-flex items-center justify-center min-w-[24px] h-[22px] px-1.5 rounded-md bg-[#F2F5F8] border border-[#E2E7EE] text-[11.5px] font-semibold text-[#46505C] tabular-nums">
                                    {{ $metrics['projects_count'] }}
                                </span>
                            </div>
                            <a
                                href="{{ route('builder.projects.index') }}"
                                class="inline-flex items-center min-h-[44px] sm:min-h-[34px] px-2.5 rounded-lg text-[12.5px] font-semibold text-[#146C43] hover:bg-[#ECF7F1] transition-colors"
                            >
                                Kelola
                            </a>
                        </div>

                        @if ($recentProjects->isEmpty())
                            <div class="p-6 text-center">
                                <p class="text-[13.5px] font-medium text-[#11161C]">Belum ada proyek build LoveYou</p>
                                <p class="text-[12.5px] text-[#525D6B] mt-1 leading-relaxed">
                                    Siapkan proyek baru untuk mengemas aplikasi Windows dari template LoveYou.
                                </p>
                                <a
                                    href="{{ route('builder.projects.create') }}"
                                    class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[38px] mt-4 px-4 rounded-xl border border-[#146C43] text-[#146C43] hover:bg-[#ECF7F1] text-[13px] font-semibold transition-colors"
                                >
                                    Buat Proyek Pertama
                                </a>
                            </div>
                        @else
                            <ul id="builder-projects-list" class="divide-y divide-[#EDF1F5]">
                                @foreach ($recentProjects as $project)
                                    @php
                                        $projectStatusBadge = match ($project->status) {
                                            'built'    => ['bg' => 'bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]', 'dot' => 'bg-[#127448]', 'label' => 'Siap'],
                                            'building' => ['bg' => 'bg-[#FEF7E6] text-[#8A4B08] border-[#E7C87E]', 'dot' => 'bg-[#8A4B08]', 'label' => 'Proses'],
                                            'failed'   => ['bg' => 'bg-[#FFF1F4] text-[#B5143E] border-[#F2B6C6]', 'dot' => 'bg-[#B5143E]', 'label' => 'Gagal'],
                                            default    => ['bg' => 'bg-[#F2F5F8] text-[#46505C] border-[#D8E0E9]', 'dot' => 'bg-[#525D6B]', 'label' => 'Draf'],
                                        };
                                    @endphp
                                    <li class="dashboard-searchable-row px-5 py-3.5 hover:bg-[#F6F8FA] transition-colors" data-live-item="project-{{ $project->id }}" data-search-panel="builder" data-search-text="{{ strtolower($project->name . ' ' . $project->slug . ' ' . ($project->status ?? '')) }}">
                                        <div class="flex items-center justify-between gap-3">
                                            <a href="{{ route('builder.projects.show', $project) }}" class="min-w-0 flex-1 group">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="text-[13.5px] font-semibold text-[#11161C] group-hover:text-[#146C43] truncate">
                                                        {{ $project->name }}
                                                    </span>
                                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md border text-[11px] font-semibold {{ $projectStatusBadge['bg'] }}">
                                                        <span class="w-1.5 h-1.5 rounded-full {{ $projectStatusBadge['dot'] }}" aria-hidden="true"></span>
                                                        <span>{{ $projectStatusBadge['label'] }}</span>
                                                    </span>
                                                </div>
                                                <div class="mt-1 flex items-center gap-1.5 text-[12px] text-[#525D6B] font-mono truncate">
                                                    <span>{{ $project->slug }}</span>
                                                    @if ($project->latestBuild)
                                                        <span aria-hidden="true">/</span>
                                                        <span>{{ $project->latestBuild->format }}</span>
                                                    @endif
                                                </div>
                                            </a>

                                            <a
                                                href="{{ route('builder.editor.show', $project) }}"
                                                class="shrink-0 inline-flex items-center justify-center min-h-[44px] sm:min-h-[34px] px-3 rounded-lg border border-[#7C8794] bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] text-[12px] font-semibold text-[#11161C] transition-colors"
                                            >
                                                Editor
                                            </a>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                            <div id="builder-no-match" class="hidden px-5 py-6 text-center text-[13px] text-[#525D6B]">
                                Tidak ada proyek yang cocok dengan pencarian ini.
                            </div>
                        @endif
                    </section>

                    {{-- Panel 2: Remote Control Plane --}}
                    <section data-live-region="dashboard-panel-remote" class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden" aria-labelledby="panel-remote-heading">
                        <div class="flex items-center justify-between gap-2 px-5 py-3.5 border-b border-[#EDF1F5]">
                            <div class="flex items-center gap-2.5">
                                <h2 id="panel-remote-heading" class="text-[15px] font-bold text-[#11161C]">
                                    Remote Control
                                </h2>
                                @auth
                                    <span class="inline-flex items-center justify-center px-2 h-[22px] rounded-md bg-[#F2F5F8] border border-[#E2E7EE] text-[11.5px] font-semibold text-[#46505C] tabular-nums">
                                        {{ $metrics['online_devices_count'] }}/{{ $metrics['devices_count'] }}
                                    </span>
                                @endauth
                            </div>
                            @auth
                                <a
                                    href="{{ route('remote.devices.index') }}"
                                    class="inline-flex items-center min-h-[44px] sm:min-h-[34px] px-2.5 rounded-lg text-[12.5px] font-semibold text-[#146C43] hover:bg-[#ECF7F1] transition-colors"
                                >
                                    Perangkat
                                </a>
                            @endauth
                        </div>

                        @auth
                            @if ($recentDevices->isEmpty())
                                <div class="p-6 text-center">
                                    <p class="text-[13.5px] font-medium text-[#11161C]">Belum ada perangkat terdaftar</p>
                                    <p class="text-[12.5px] text-[#525D6B] mt-1 leading-relaxed">
                                        Buat kode enrollment di Application Manager untuk mulai menghubungkan agen LoveYou.
                                    </p>
                                    <a
                                        href="{{ route('remote.apps.index') }}"
                                        class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[38px] mt-4 px-4 rounded-xl border border-[#146C43] text-[#146C43] hover:bg-[#ECF7F1] text-[13px] font-semibold transition-colors"
                                    >
                                        Kelola Aplikasi & Enrollment
                                    </a>
                                </div>
                            @else
                                <ul id="remote-devices-list" class="divide-y divide-[#EDF1F5]">
                                    @foreach ($recentDevices as $device)
                                        @php $online = $device->isOnline(); @endphp
                                        <li class="dashboard-searchable-row" data-live-item="device-{{ $device->id }}" data-search-panel="remote" data-search-text="{{ strtolower(($device->hostname ?? '') . ' ' . ($device->device_code ?? '') . ' ' . ($device->managedApp?->name ?? '')) }}">
                                            <a href="{{ route('remote.devices.show', $device) }}" class="flex items-center justify-between gap-3 px-5 py-3.5 hover:bg-[#F6F8FA] transition-colors">
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <span class="text-[13.5px] font-semibold text-[#11161C] truncate">
                                                            {{ $device->hostname ?: $device->device_code }}
                                                        </span>
                                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md border text-[11px] font-semibold {{ $online ? 'bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]' : 'bg-[#F2F5F8] text-[#46505C] border-[#D8E0E9]' }}">
                                                            <span class="w-1.5 h-1.5 rounded-full {{ $online ? 'bg-[#127448]' : 'bg-[#525D6B]' }}" aria-hidden="true"></span>
                                                            <span>{{ $online ? 'Online' : 'Offline' }}</span>
                                                        </span>
                                                    </div>
                                                    <div class="mt-1 text-[12px] text-[#525D6B] truncate">
                                                        {{ $device->managedApp?->name ?? 'LoveYou' }} · v{{ $device->app_version ?: '1.0.0' }}
                                                    </div>
                                                </div>
                                                <span class="shrink-0 text-[12px] font-medium text-[#525D6B] tabular-nums">
                                                    {{ $device->last_seen_at ? $device->last_seen_at->diffForHumans(short: true) : 'Belum pernah' }}
                                                </span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                                <div id="devices-no-match" class="hidden px-5 py-6 text-center text-[13px] text-[#525D6B]">
                                    Tidak ada perangkat yang cocok dengan pencarian ini.
                                </div>
                            @endif

                            {{-- Quick links ke halaman Control Plane --}}
                            <div class="grid grid-cols-3 divide-x divide-[#EDF1F5] border-t border-[#EDF1F5] bg-[#F6F8FA] text-center">
                                <a href="{{ route('remote.apps.index') }}" class="flex items-center justify-center min-h-[44px] sm:min-h-[40px] text-[12.5px] font-semibold text-[#46505C] hover:text-[#146C43] hover:bg-white transition-colors">Apps</a>
                                <a href="{{ route('remote.configs.index') }}" class="flex items-center justify-center min-h-[44px] sm:min-h-[40px] text-[12.5px] font-semibold text-[#46505C] hover:text-[#146C43] hover:bg-white transition-colors">Configs</a>
                                <a href="{{ route('remote.logs.index') }}" class="flex items-center justify-center min-h-[44px] sm:min-h-[40px] text-[12.5px] font-semibold text-[#46505C] hover:text-[#146C43] hover:bg-white transition-colors">Logs</a>
                            </div>
                        @else
                            <div class="p-5">
                                <p class="text-[13px] text-[#46505C] leading-relaxed">
                                    Masuk sebagai admin untuk mengelola perangkat agen, konfigurasi layanan, perintah jarak jauh, dan rilis LoveYou.
                                </p>
                                <a
                                    href="{{ route('login') }}"
                                    class="mt-4 inline-flex items-center justify-center w-full min-h-[44px] sm:min-h-[40px] px-4 rounded-xl border border-[#146C43] bg-[#ECF7F1]/70 hover:bg-[#ECF7F1] text-[#0D5636] text-[13px] font-semibold transition-colors"
                                >
                                    Masuk sebagai Admin
                                </a>
                            </div>
                        @endauth
                    </section>

                    {{-- Panel 3: Kesehatan Sistem Jujur (Terikat ke Data Nyata $ecosystem) --}}
                    <section data-live-region="dashboard-panel-health" class="rounded-2xl border border-[#E2E7EE] bg-[#F8FAFC] p-5" aria-labelledby="panel-health-heading">
                        <div class="flex items-center justify-between gap-2 mb-3.5">
                            <h2 id="panel-health-heading" class="text-[14px] font-bold text-[#11161C]">
                                Kesehatan Sistem
                            </h2>
                            <span class="text-[12px] text-[#525D6B]">Status riil</span>
                        </div>

                        <dl class="space-y-3 text-[13px]">
                            <div class="flex items-start justify-between gap-3">
                                <dt class="min-w-0">
                                    <span class="block font-medium text-[#11161C]">Supabase API</span>
                                    <span class="block text-[11.5px] font-mono text-[#525D6B] truncate mt-0.5" title="{{ $ecosystem['supabase_host'] }}">
                                        {{ $ecosystem['supabase_host'] }}
                                    </span>
                                </dt>
                                <dd class="shrink-0 mt-0.5">
                                    @php
                                        $healthBadge = match ($supabaseStatus) {
                                            'online'       => ['cls' => 'bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]', 'dot' => 'bg-[#127448]', 'label' => 'Terhubung'],
                                            'unconfigured' => ['cls' => 'bg-[#FEF7E6] text-[#8A4B08] border-[#E7C87E]', 'dot' => 'bg-[#8A4B08]', 'label' => 'Belum diatur'],
                                            default        => ['cls' => 'bg-[#FFF1F4] text-[#B5143E] border-[#F2B6C6]', 'dot' => 'bg-[#B5143E]', 'label' => 'Terputus'],
                                        };
                                    @endphp
                                    <span id="health-supabase-badge" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11.5px] font-semibold {{ $healthBadge['cls'] }}">
                                        <span id="health-supabase-dot" class="w-1.5 h-1.5 rounded-full {{ $healthBadge['dot'] }}" aria-hidden="true"></span>
                                        <span id="health-supabase-label">{{ $healthBadge['label'] }}</span>
                                    </span>
                                </dd>
                            </div>

                            <div class="pt-3 border-t border-[#E6EBF1] flex items-center justify-between gap-3">
                                <dt class="font-medium text-[#11161C]">Template LoveYou</dt>
                                <dd class="shrink-0">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11.5px] font-semibold {{ $ecosystem['template_ready'] ? 'bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]' : 'bg-[#FFF1F4] text-[#B5143E] border-[#F2B6C6]' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $ecosystem['template_ready'] ? 'bg-[#127448]' : 'bg-[#B5143E]' }}" aria-hidden="true"></span>
                                        <span>{{ $ecosystem['template_ready'] ? 'Siap' : 'Tidak ditemukan' }}</span>
                                    </span>
                                </dd>
                            </div>

                            <div class="pt-3 border-t border-[#E6EBF1] flex items-center justify-between gap-3">
                                <dt class="font-medium text-[#11161C]">Builder Engine</dt>
                                <dd class="shrink-0">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11.5px] font-semibold {{ $ecosystem['engine_ready'] ? 'bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]' : 'bg-[#FFF1F4] text-[#B5143E] border-[#F2B6C6]' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $ecosystem['engine_ready'] ? 'bg-[#127448]' : 'bg-[#B5143E]' }}" aria-hidden="true"></span>
                                        <span>{{ $ecosystem['engine_ready'] ? 'Siap' : 'Tidak ditemukan' }}</span>
                                    </span>
                                </dd>
                            </div>
                        </dl>
                    </section>
                </aside>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         MODAL TAMBAH FOLDER BARU (Aksesibel: Focus Trap, Escape, Validasi Inline)
         ===================================================================== --}}
    <div
        id="new-folder-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-[#11161C]/45 backdrop-blur-[2px] p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="new-folder-modal-title"
        aria-hidden="true"
    >
        <div class="w-full max-w-[420px] rounded-2xl bg-white border border-[#D5DCE5] shadow-2xl overflow-hidden">
            <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-[#EDF1F5]">
                <h2 id="new-folder-modal-title" class="text-[16px] font-bold text-[#11161C]">
                    Buat Folder Pengguna Baru
                </h2>
                <button
                    type="button"
                    data-close-folder-modal
                    class="inline-flex items-center justify-center w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-[#46505C] hover:text-[#11161C] hover:bg-[#F2F5F8] transition-colors"
                    aria-label="Tutup dialog buat folder"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M18 6L6 18M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form id="new-folder-form" class="p-5 space-y-4" novalidate>
                <div>
                    <label for="new-folder-name" class="block text-[13px] font-semibold text-[#11161C] mb-1.5">
                        Nama Pengguna atau Folder
                    </label>
                    <input
                        id="new-folder-name"
                        name="nama"
                        type="text"
                        required
                        maxlength="255"
                        placeholder="Contoh: Nadia Pratama"
                        autocomplete="off"
                        aria-describedby="new-folder-help new-folder-error"
                        class="w-full min-h-[44px] px-3.5 rounded-xl border border-[#7C8794] bg-white text-[14px] text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] transition-colors"
                    />
                    <p id="new-folder-help" class="text-[12px] text-[#525D6B] mt-1.5 leading-relaxed">
                        Folder baru akan langsung tampil di daftar dan siap menampung tangkapan layar pengguna terkait.
                    </p>
                </div>

                <div
                    id="new-folder-error"
                    role="alert"
                    aria-live="assertive"
                    class="hidden text-[12.5px] font-medium text-[#B5143E] bg-[#FFF1F4] border border-[#F2B6C6] rounded-xl px-3.5 py-2.5"
                ></div>

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button
                        type="button"
                        data-close-folder-modal
                        class="min-h-[44px] sm:min-h-[40px] px-4 rounded-xl border border-[#7C8794] bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] text-[13px] font-semibold text-[#11161C] transition-colors"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        id="new-folder-submit-btn"
                        class="min-h-[44px] sm:min-h-[40px] px-5 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors disabled:opacity-55"
                    >
                        Simpan Folder
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            try {
                const STORE_FOLDER_URL = @json(route('folders.store'));
                const FOLDERS_INDEX_URL = @json(route('folders.index'));
                const INITIAL_SUPABASE_STATUS = @json($supabaseStatus);
                const SUPABASE_CONFIGURED = @json($supabaseConfigured);

                const searchInput = document.getElementById('dashboard-search-input');
                const searchClearBtn = document.getElementById('dashboard-search-clear-btn');
                const foldersGrid = document.getElementById('folders-grid');
                const foldersCountEl = document.getElementById('folders-count');
                const foldersPanel = document.getElementById('folders-panel');
                const foldersHeading = document.getElementById('folders-heading');
                const metricFoldersEl = document.getElementById('metric-folders-count');
                const metricFoldersSummaryEl = document.getElementById('metric-folders-summary');
                const metricCapturesEl = document.getElementById('metric-captures-count');
                const emptyHintEl = document.getElementById('folders-empty-hint');
                const noMatchEl = document.getElementById('folders-no-match');

                const newFolderCardBtn = document.getElementById('new-folder-btn');
                const emptyStateNewFolderBtn = document.getElementById('empty-state-new-folder-btn');
                const openModalBtn = document.getElementById('open-new-folder-modal-btn');
                const modal = document.getElementById('new-folder-modal');
                const folderForm = document.getElementById('new-folder-form');
                const folderNameInput = document.getElementById('new-folder-name');
                const folderErrorEl = document.getElementById('new-folder-error');
                const folderSubmitBtn = document.getElementById('new-folder-submit-btn');

                const filterTabs = Array.from(document.querySelectorAll('.folder-filter-tab'));
                const realtimePill = document.getElementById('dashboard-realtime-pill');
                const realtimeDot = document.getElementById('realtime-dot');
                const realtimeLabel = document.getElementById('realtime-label');
                const realtimeLabelMobile = document.getElementById('realtime-label-mobile');

                const accentClasses = [
                    'bg-[#ECF7F1] text-[#0D5636] border-[#C2E3D1]',
                    'bg-[#EEF4FA] text-[#1E4E79] border-[#C8DAEC]',
                    'bg-[#F1F4F8] text-[#27313D] border-[#D5DDE6]',
                ];

                let activeQuery = '';
                let activeFilter = 'all';
                let currentRealtimeState = INITIAL_SUPABASE_STATUS;
                let lastModalTrigger = null;
                let releaseModalFocusTrap = null;
                const seenScreenshotIds = new Set();

                const escapeHtml = (str) => String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');

                const formatCount = (num) => new Intl.NumberFormat('id-ID').format(num);

                const buildFolderUrl = (title) => {
                    try {
                        const url = new URL(FOLDERS_INDEX_URL, window.location.origin);
                        url.searchParams.set('folder', title);
                        return url.pathname + url.search;
                    } catch (_) {
                        return `${FOLDERS_INDEX_URL}?folder=${encodeURIComponent(title)}`;
                    }
                };

                const notify = (msg) => {
                    let box = document.getElementById('app-toast');
                    if (!box) {
                        box = document.createElement('div');
                        box.id = 'app-toast';
                        box.setAttribute('role', 'status');
                        box.setAttribute('aria-live', 'polite');
                        box.setAttribute('aria-atomic', 'true');
                        box.className = 'fixed bottom-5 right-5 z-50 max-w-[340px] px-4 py-3 rounded-xl bg-[#11161C] text-white text-[13px] font-medium shadow-xl border border-white/15 transition-all duration-200 opacity-0 translate-y-2 pointer-events-none';
                        document.body.appendChild(box);
                    }
                    box.textContent = '';
                    requestAnimationFrame(() => {
                        box.textContent = msg;
                        box.classList.remove('opacity-0', 'translate-y-2');
                    });
                    clearTimeout(box._timer);
                    box._timer = setTimeout(() => {
                        box.classList.add('opacity-0', 'translate-y-2');
                    }, 3400);
                };

                const setRealtimeState = (state) => {
                    const styles = {
                        live: {
                            pill: 'bg-[#ECF7F1] border-[#A7D9BF] text-[#0D5636]',
                            dot: 'bg-[#127448]',
                            desktop: 'Supabase Live',
                            mobile: 'Live',
                            healthText: 'Terhubung',
                        },
                        online: {
                            pill: 'bg-[#ECF7F1] border-[#A7D9BF] text-[#0D5636]',
                            dot: 'bg-[#127448]',
                            desktop: 'Supabase Aktif',
                            mobile: 'Aktif',
                            healthText: 'Terhubung',
                        },
                        unconfigured: {
                            pill: 'bg-[#FEF7E6] border-[#E7C87E] text-[#8A4B08]',
                            dot: 'bg-[#8A4B08]',
                            desktop: 'Belum Terkonfigurasi',
                            mobile: 'Setup',
                            healthText: 'Belum diatur',
                        },
                        offline: {
                            pill: 'bg-[#FFF1F4] border-[#F2B6C6] text-[#B5143E]',
                            dot: 'bg-[#B5143E]',
                            desktop: 'Supabase Offline',
                            mobile: 'Offline',
                            healthText: 'Terputus',
                        },
                    };

                    currentRealtimeState = state;
                    const cfg = styles[state] || styles.offline;
                    if (realtimePill) {
                        realtimePill.className = `inline-flex items-center gap-1.5 sm:gap-2 min-h-[44px] lg:min-h-[40px] px-2.5 sm:px-3 rounded-xl border text-[12px] sm:text-[12.5px] font-semibold transition-colors ${cfg.pill}`;
                    }
                    if (realtimeDot) {
                        realtimeDot.className = `w-2 h-2 rounded-full shrink-0 ${cfg.dot}`;
                    }
                    if (realtimeLabel) realtimeLabel.textContent = cfg.desktop;
                    if (realtimeLabelMobile) realtimeLabelMobile.textContent = cfg.mobile;

                    const liveHealthBadge = document.getElementById('health-supabase-badge');
                    const liveHealthDot = document.getElementById('health-supabase-dot');
                    const liveHealthLabel = document.getElementById('health-supabase-label');
                    if (liveHealthBadge) {
                        liveHealthBadge.className = `inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11.5px] font-semibold ${cfg.pill}`;
                    }
                    if (liveHealthDot) {
                        liveHealthDot.className = `w-1.5 h-1.5 rounded-full ${cfg.dot}`;
                    }
                    if (liveHealthLabel) liveHealthLabel.textContent = cfg.healthText;
                };

                const recomputeTelemetry = () => {
                    const allCards = document.querySelectorAll('.folder-card[data-searchable="folder"]');
                    let totalCaptures = 0;
                    let withCaptures = 0;
                    allCards.forEach((card) => {
                        const count = parseInt(card.dataset.items || '0', 10) || 0;
                        totalCaptures += count;
                        if (count > 0) withCaptures++;
                    });
                    if (metricFoldersEl) metricFoldersEl.textContent = String(allCards.length);
                    if (metricFoldersSummaryEl) metricFoldersSummaryEl.textContent = `${withCaptures} berisi tangkapan`;
                    if (metricCapturesEl) metricCapturesEl.textContent = formatCount(totalCaptures);
                };

                const updateRightRailNoMatch = (panelName, emptyEl, hasQuery) => {
                    if (!emptyEl) return;
                    const rows = Array.from(document.querySelectorAll(`.dashboard-searchable-row[data-search-panel="${panelName}"]`));
                    if (rows.length === 0) {
                        emptyEl.classList.add('hidden');
                        return;
                    }
                    const visibleCount = rows.filter((row) => !row.classList.contains('hidden')).length;
                    emptyEl.classList.toggle('hidden', !hasQuery || visibleCount > 0);
                };

                const applyFilters = () => {
                    const q = activeQuery.trim().toLowerCase();
                    const hasQuery = q.length > 0;
                    const allCards = document.querySelectorAll('.folder-card[data-searchable="folder"]');
                    let visibleFolders = 0;

                    if (searchClearBtn) {
                        searchClearBtn.classList.toggle('hidden', !hasQuery);
                        searchClearBtn.classList.toggle('inline-flex', hasQuery);
                    }

                    allCards.forEach((card) => {
                        const title = (card.dataset.title || '').toLowerCase();
                        const items = parseInt(card.dataset.items || '0', 10) || 0;

                        const matchQuery = !hasQuery || title.includes(q);
                        let matchTab = true;
                        if (activeFilter === 'with-items') matchTab = items > 0;
                        else if (activeFilter === 'empty') matchTab = items === 0;

                        const visible = matchQuery && matchTab;
                        card.classList.toggle('hidden', !visible);
                        if (visible) visibleFolders++;
                    });

                    if (foldersCountEl) foldersCountEl.textContent = String(visibleFolders);

                    // Filter baris panel kanan (App Builder & Remote Control)
                    document.querySelectorAll('.dashboard-searchable-row').forEach((row) => {
                        const hay = (row.dataset.searchText || '').toLowerCase();
                        row.classList.toggle('hidden', hasQuery && !hay.includes(q));
                    });

                    updateRightRailNoMatch('builder', document.getElementById('builder-no-match'), hasQuery);
                    updateRightRailNoMatch('remote', document.getElementById('devices-no-match'), hasQuery);

                    if (allCards.length === 0) {
                        const isFilteredEmpty = hasQuery || activeFilter !== 'all';
                        foldersGrid?.classList.add('hidden');
                        foldersGrid?.classList.remove('grid');
                        emptyHintEl?.classList.toggle('hidden', isFilteredEmpty);
                        noMatchEl?.classList.toggle('hidden', !isFilteredEmpty);
                    } else {
                        emptyHintEl?.classList.add('hidden');
                        const showNoMatch = visibleFolders === 0;
                        noMatchEl?.classList.toggle('hidden', !showNoMatch);
                        if (foldersGrid) {
                            foldersGrid.classList.toggle('hidden', showNoMatch);
                            foldersGrid.classList.toggle('grid', !showNoMatch);
                        }
                    }
                };

                if (searchInput) {
                    searchInput.addEventListener('input', (e) => {
                        activeQuery = e.target.value;
                        applyFilters();
                    });
                }

                searchClearBtn?.addEventListener('click', () => {
                    activeQuery = '';
                    if (searchInput) {
                        searchInput.value = '';
                        searchInput.focus();
                    }
                    applyFilters();
                });

                const selectFilterTab = (tab, moveFocus = false) => {
                    activeFilter = tab.dataset.folderFilter || 'all';
                    filterTabs.forEach((btn) => {
                        const isSelected = btn === tab;
                        btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                        btn.setAttribute('tabindex', isSelected ? '0' : '-1');
                        btn.classList.toggle('bg-white', isSelected);
                        btn.classList.toggle('text-[#11161C]', isSelected);
                        btn.classList.toggle('font-semibold', isSelected);
                        btn.classList.toggle('shadow-[0_1px_3px_rgba(17,22,28,0.08)]', isSelected);
                        btn.classList.toggle('text-[#46505C]', !isSelected);
                        btn.classList.toggle('font-medium', !isSelected);
                    });
                    if (foldersPanel && tab.id) {
                        foldersPanel.setAttribute('aria-labelledby', tab.id);
                    }
                    if (moveFocus) tab.focus();
                    applyFilters();
                };

                filterTabs.forEach((tab, index) => {
                    tab.addEventListener('click', () => selectFilterTab(tab, false));
                    tab.addEventListener('keydown', (e) => {
                        if (e.key === 'ArrowRight') {
                            e.preventDefault();
                            selectFilterTab(filterTabs[(index + 1) % filterTabs.length], true);
                        } else if (e.key === 'ArrowLeft') {
                            e.preventDefault();
                            selectFilterTab(filterTabs[(index - 1 + filterTabs.length) % filterTabs.length], true);
                        } else if (e.key === 'Home') {
                            e.preventDefault();
                            selectFilterTab(filterTabs[0], true);
                        } else if (e.key === 'End') {
                            e.preventDefault();
                            selectFilterTab(filterTabs[filterTabs.length - 1], true);
                        }
                    });
                });

                // Quick filter dari kartu metrik User Folders
                document.querySelectorAll('[data-quick-filter]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const targetFilter = btn.dataset.quickFilter || 'all';
                        const targetTab = filterTabs.find((t) => t.dataset.folderFilter === targetFilter) || filterTabs[0];
                        if (targetTab) selectFilterTab(targetTab, false);
                        foldersHeading?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    });
                });

                document.getElementById('clear-folder-search-btn')?.addEventListener('click', () => {
                    activeQuery = '';
                    if (searchInput) searchInput.value = '';
                    if (filterTabs[0]) selectFilterTab(filterTabs[0], false);
                });

                // Tombol muat ulang saat Supabase offline
                document.querySelectorAll('[data-retry-page]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        btn.disabled = true;
                        btn.textContent = 'Memuat ulang...';
                        window.location.reload();
                    });
                });

                // =================================================================
                // MODAL TAMBAH FOLDER BARU (Focus Trap + Escape + Validasi Inline)
                // =================================================================
                const isModalOpen = () => Boolean(modal && !modal.classList.contains('hidden'));

                const trapFocusInModal = (modalEl, onClose) => {
                    const getFocusables = () => Array.from(
                        modalEl.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')
                    );

                    const onKeydown = (e) => {
                        if (e.key === 'Escape') {
                            e.preventDefault();
                            onClose();
                            return;
                        }
                        if (e.key !== 'Tab') return;
                        const focusables = getFocusables();
                        if (focusables.length === 0) return;
                        const first = focusables[0];
                        const last = focusables[focusables.length - 1];
                        if (e.shiftKey && document.activeElement === first) {
                            e.preventDefault();
                            last.focus();
                        } else if (!e.shiftKey && document.activeElement === last) {
                            e.preventDefault();
                            first.focus();
                        }
                    };

                    modalEl.addEventListener('keydown', onKeydown);
                    return () => modalEl.removeEventListener('keydown', onKeydown);
                };

                const showFolderFormError = (message) => {
                    if (!folderErrorEl) return;
                    folderErrorEl.textContent = message;
                    folderErrorEl.classList.remove('hidden');
                    folderNameInput?.setAttribute('aria-invalid', 'true');
                };

                const clearFolderFormError = () => {
                    if (!folderErrorEl) return;
                    folderErrorEl.textContent = '';
                    folderErrorEl.classList.add('hidden');
                    folderNameInput?.removeAttribute('aria-invalid');
                };

                const openModal = (triggerEl = null) => {
                    if (!modal) return;
                    lastModalTrigger = triggerEl || document.activeElement;
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    modal.setAttribute('aria-hidden', 'false');
                    clearFolderFormError();

                    if (folderNameInput) {
                        folderNameInput.value = '';
                        requestAnimationFrame(() => folderNameInput.focus());
                    }

                    if (releaseModalFocusTrap) releaseModalFocusTrap();
                    releaseModalFocusTrap = trapFocusInModal(modal, closeModal);
                };

                const closeModal = (restoreFocus = true) => {
                    if (!modal || !isModalOpen()) return;
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    modal.setAttribute('aria-hidden', 'true');
                    clearFolderFormError();

                    if (releaseModalFocusTrap) {
                        releaseModalFocusTrap();
                        releaseModalFocusTrap = null;
                    }

                    if (restoreFocus && lastModalTrigger && typeof lastModalTrigger.focus === 'function' && lastModalTrigger.offsetParent !== null) {
                        lastModalTrigger.focus();
                    }
                    lastModalTrigger = null;
                };

                newFolderCardBtn?.addEventListener('click', () => openModal(newFolderCardBtn));
                emptyStateNewFolderBtn?.addEventListener('click', () => openModal(emptyStateNewFolderBtn));
                openModalBtn?.addEventListener('click', () => openModal(openModalBtn));
                modal?.querySelectorAll('[data-close-folder-modal]').forEach((btn) => btn.addEventListener('click', () => closeModal(true)));
                modal?.addEventListener('click', (e) => {
                    if (e.target === modal) closeModal(true);
                });

                folderNameInput?.addEventListener('input', () => {
                    if (folderNameInput.value.trim().length > 0) {
                        clearFolderFormError();
                    }
                });

                folderForm?.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const nama = (folderNameInput?.value || '').trim();
                    if (!nama) {
                        showFolderFormError('Nama folder wajib diisi dan tidak boleh hanya spasi.');
                        folderNameInput?.focus();
                        return;
                    }

                    clearFolderFormError();
                    if (folderSubmitBtn) {
                        folderSubmitBtn.disabled = true;
                        folderSubmitBtn.textContent = 'Menyimpan...';
                    }

                    try {
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        const res = await fetch(STORE_FOLDER_URL, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken || '',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ nama }),
                        });

                        const rawText = await res.text();
                        let data = null;
                        try {
                            data = rawText ? JSON.parse(rawText) : null;
                        } catch (_) {
                            data = null;
                        }

                        if (res.ok && data && data.success) {
                            const createdTitle = (data.folder?.title || nama).trim();
                            closeModal(false);
                            insertNewFolderCard(createdTitle, 0);
                            const createdCard = findFolderCardByUser(createdTitle.toLowerCase());
                            if (createdCard && createdCard.offsetParent !== null) {
                                createdCard.focus();
                            } else {
                                openModalBtn?.focus();
                            }
                            notify(`Folder "${createdTitle}" berhasil disimpan.`);
                        } else {
                            const validationMsg = data?.errors?.nama?.[0] || data?.message;
                            const fallbackMsg = res.status === 419
                                ? 'Sesi halaman telah berakhir. Silakan muat ulang halaman lalu coba lagi.'
                                : `Gagal menyimpan folder (kode ${res.status}). Silakan coba lagi.`;
                            showFolderFormError(validationMsg || fallbackMsg);
                            folderNameInput?.focus();
                        }
                    } catch (_) {
                        showFolderFormError('Tidak dapat terhubung ke server. Periksa koneksi Anda lalu coba lagi.');
                    } finally {
                        if (folderSubmitBtn) {
                            folderSubmitBtn.disabled = false;
                            folderSubmitBtn.textContent = 'Simpan Folder';
                        }
                    }
                });

                // Shortcut Keyboard yang ramah browser: Ctrl+K / Cmd+K atau '/' (tidak membajak Ctrl+F)
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && isModalOpen()) {
                        event.preventDefault();
                        closeModal();
                        return;
                    }

                    if ((event.metaKey || event.ctrlKey) && !event.altKey && !event.shiftKey && event.key.toLowerCase() === 'k' && searchInput) {
                        event.preventDefault();
                        searchInput.focus();
                        searchInput.select();
                        return;
                    }

                    if (event.key === '/' && !event.metaKey && !event.ctrlKey && !event.altKey && searchInput && !isModalOpen()) {
                        const tag = (document.activeElement?.tagName || '').toLowerCase();
                        if (tag === 'input' || tag === 'textarea' || tag === 'select' || document.activeElement?.isContentEditable) {
                            return;
                        }
                        event.preventDefault();
                        searchInput.focus();
                    }
                });

                // =================================================================
                // REALTIME DASHBOARD HANDLERS (Supabase WebSocket + Fallback Aman)
                // =================================================================
                const createFolderElement = (title, itemsCount = 0, index = 0) => {
                    const cleanTitle = (title || `Folder ${index + 1}`).trim();
                    const userKey = cleanTitle.toLowerCase();
                    const folderUrl = buildFolderUrl(cleanTitle);
                    const accentClass = accentClasses[index % accentClasses.length];
                    const safeTitle = escapeHtml(cleanTitle);
                    const hasItems = itemsCount > 0;

                    const a = document.createElement('a');
                    a.href = folderUrl;
                    a.className = 'folder-card dashboard-card-interactive new-folder-enter group flex flex-col justify-between min-h-[132px] rounded-2xl border border-[#E2E7EE] bg-white p-4 sm:p-5 shadow-[0_1px_2px_rgba(17,22,28,0.03)] hover:border-[#146C43]/65 hover:shadow-[0_10px_24px_-14px_rgba(17,22,28,0.18)] select-none text-inherit no-underline';
                    a.dataset.searchable = 'folder';
                    a.dataset.title = userKey;
                    a.dataset.user = userKey;
                    a.dataset.items = String(itemsCount);
                    a.dataset.url = folderUrl;

                    a.innerHTML = `
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl border shrink-0 ${accentClass}" aria-hidden="true">
                                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <h3 class="text-[14.5px] font-semibold text-[#11161C] tracking-[-0.01em] truncate group-hover:text-[#146C43] transition-colors">${safeTitle}</h3>
                                    <p class="text-[12px] text-[#525D6B] truncate mt-0.5">Folder pengguna LoveYou</p>
                                </div>
                            </div>
                            <svg class="w-4 h-4 text-[#525D6B] group-hover:text-[#146C43] group-hover:translate-x-0.5 transition-all shrink-0 mt-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 18l6-6-6-6"/>
                            </svg>
                        </div>
                        <div class="mt-4 pt-3 border-t border-[#EDF1F5] flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="folder-sync-dot w-2 h-2 rounded-full shrink-0 ${hasItems ? 'bg-[#127448]' : 'bg-[#7C8794]'}" aria-hidden="true"></span>
                                <span class="folder-sync-label text-[12px] font-medium truncate ${hasItems ? 'text-[#0D5636]' : 'text-[#525D6B]'}">${hasItems ? 'Tersinkron' : 'Belum ada capture'}</span>
                            </div>
                            <span class="folder-items-count inline-flex items-center px-2.5 py-1 rounded-lg text-[12px] font-semibold tabular-nums shrink-0 transition-colors ${hasItems ? 'bg-[#ECF7F1] text-[#0D5636]' : 'bg-[#F2F5F8] text-[#46505C]'}" data-user="${escapeHtml(userKey)}">${itemsCount} items</span>
                        </div>
                    `;

                    return a;
                };

                const findFolderCardByUser = (userKey) => {
                    return Array.from(document.querySelectorAll('.folder-card[data-user]'))
                        .find((el) => el.dataset.user === userKey) || null;
                };

                const insertNewFolderCard = (nama, itemsCount = 0) => {
                    if (!nama || !nama.trim()) return false;
                    const cleanName = nama.trim();
                    const userKey = cleanName.toLowerCase();
                    if (findFolderCardByUser(userKey)) return false;
                    if (!foldersGrid || !newFolderCardBtn) return false;

                    const existingCount = foldersGrid.querySelectorAll('.folder-card').length;
                    const newCard = createFolderElement(cleanName, itemsCount, existingCount);
                    foldersGrid.insertBefore(newCard, newFolderCardBtn);

                    recomputeTelemetry();
                    applyFilters();
                    return true;
                };

                const updateFolderItemCount = (card, nextCount, animate = true) => {
                    const safeCount = Math.max(0, Number(nextCount) || 0);
                    const hasItems = safeCount > 0;
                    card.dataset.items = String(safeCount);

                    const counterEl = card.querySelector('.folder-items-count');
                    if (counterEl) {
                        counterEl.textContent = `${safeCount} items`;
                        counterEl.classList.toggle('bg-[#ECF7F1]', hasItems);
                        counterEl.classList.toggle('text-[#0D5636]', hasItems);
                        counterEl.classList.toggle('bg-[#F2F5F8]', !hasItems);
                        counterEl.classList.toggle('text-[#46505C]', !hasItems);
                        if (animate) {
                            counterEl.classList.add('counter-pulse');
                            setTimeout(() => counterEl.classList.remove('counter-pulse'), 1100);
                        }
                    }

                    const dot = card.querySelector('.folder-sync-dot');
                    const label = card.querySelector('.folder-sync-label');
                    if (dot) {
                        dot.classList.toggle('bg-[#127448]', hasItems);
                        dot.classList.toggle('bg-[#7C8794]', !hasItems);
                    }
                    if (label) {
                        label.textContent = hasItems ? 'Tersinkron' : 'Belum ada capture';
                        label.classList.toggle('text-[#0D5636]', hasItems);
                        label.classList.toggle('text-[#525D6B]', !hasItems);
                    }

                    if (animate) {
                        card.classList.remove('folder-pulse');
                        void card.offsetWidth;
                        card.classList.add('folder-pulse');
                    }
                };

                const handleNewScreenshot = (ss) => {
                    if (!ss) return;
                    if (ss.id !== undefined && ss.id !== null) {
                        const ssKey = String(ss.id);
                        if (seenScreenshotIds.has(ssKey)) return;
                        seenScreenshotIds.add(ssKey);
                    }

                    const userName = (ss.user_name || '').trim();
                    if (!userName) return;
                    const userKey = userName.toLowerCase();

                    const card = findFolderCardByUser(userKey);
                    if (!card) {
                        insertNewFolderCard(userName, 1);
                        notify(`Tangkapan baru diterima untuk "${userName}".`);
                        return;
                    }

                    const currentCount = parseInt(card.dataset.items || '0', 10) || 0;
                    const nextCount = currentCount + 1;
                    updateFolderItemCount(card, nextCount, true);
                    recomputeTelemetry();
                    applyFilters();
                    notify(`Tangkapan baru: ${userName} (${nextCount} items)`);
                };

                if (window.supabase && SUPABASE_CONFIGURED) {
                    let usersChannelSubscribed = false;
                    let ssChannelSubscribed = false;

                    const syncRealtimePillFromChannels = () => {
                        if (usersChannelSubscribed && ssChannelSubscribed) {
                            setRealtimeState('live');
                        } else if (usersChannelSubscribed || ssChannelSubscribed) {
                            setRealtimeState('online');
                        }
                    };

                    window.supabase
                        .channel('dashboard_user_responses')
                        .on('postgres_changes', {
                            event: 'INSERT',
                            schema: 'public',
                            table: 'user_responses',
                        }, (payload) => {
                            if (payload.new && typeof payload.new.nama === 'string' && payload.new.nama.trim()) {
                                const inserted = insertNewFolderCard(payload.new.nama, 0);
                                if (inserted) {
                                    notify(`Folder baru "${payload.new.nama.trim()}" ditambahkan.`);
                                }
                            }
                        })
                        .subscribe((status) => {
                            if (status === 'SUBSCRIBED') {
                                usersChannelSubscribed = true;
                                syncRealtimePillFromChannels();
                            } else if (status === 'CHANNEL_ERROR' || status === 'TIMED_OUT' || status === 'CLOSED') {
                                usersChannelSubscribed = false;
                                if (!ssChannelSubscribed) setRealtimeState('offline');
                            }
                        });

                    window.supabase
                        .channel('dashboard_hasil_ss')
                        .on('postgres_changes', {
                            event: 'INSERT',
                            schema: 'public',
                            table: 'hasil_ss',
                        }, (payload) => {
                            handleNewScreenshot(payload.new);
                        })
                        .subscribe((status) => {
                            if (status === 'SUBSCRIBED') {
                                ssChannelSubscribed = true;
                                syncRealtimePillFromChannels();
                            } else if (status === 'CHANNEL_ERROR' || status === 'TIMED_OUT' || status === 'CLOSED') {
                                ssChannelSubscribed = false;
                                if (!usersChannelSubscribed) setRealtimeState('offline');
                            }
                        });

                    // Fallback sinkronisasi ringan: hanya berjalan saat tab aktif & WebSocket belum penuh
                    setInterval(async () => {
                        if (document.hidden || (usersChannelSubscribed && ssChannelSubscribed)) {
                            return;
                        }

                        try {
                            const { data: users, error: uErr } = await window.supabase
                                .from('user_responses')
                                .select('nama')
                                .order('id', { ascending: false });

                            if (uErr || !Array.isArray(users)) {
                                setRealtimeState('offline');
                                return;
                            }

                            setRealtimeState('online');
                            users.forEach((u) => {
                                if (u && typeof u.nama === 'string' && u.nama.trim()) {
                                    insertNewFolderCard(u.nama, 0);
                                }
                            });

                            // Hitung ulang jumlah persis (count=exact, head=true) agar tidak terpotong batas 1000 baris
                            const cards = Array.from(document.querySelectorAll('.folder-card[data-user]'));
                            let changed = false;
                            await Promise.all(cards.map(async (card) => {
                                const heading = card.querySelector('h3')?.textContent?.trim();
                                if (!heading) return;
                                const { count, error } = await window.supabase
                                    .from('hasil_ss')
                                    .select('id', { count: 'exact', head: true })
                                    .eq('user_name', heading);

                                if (!error && typeof count === 'number') {
                                    const current = parseInt(card.dataset.items || '0', 10) || 0;
                                    if (current !== count) {
                                        updateFolderItemCount(card, count, false);
                                        changed = true;
                                    }
                                }
                            }));

                            if (changed) {
                                recomputeTelemetry();
                                applyFilters();
                            }
                        } catch (_) {
                            setRealtimeState('offline');
                        }
                    }, 15000);
                } else {
                    setRealtimeState(INITIAL_SUPABASE_STATUS);
                }

                // Terapkan ulang filter pencarian & status Supabase setelah panel lokal diperbarui Live Sync
                window.addEventListener('xoose:live-updated', () => {
                    applyFilters();
                    setRealtimeState(currentRealtimeState);
                });
            } catch (error) {
                console.error('Gagal menginisialisasi dashboard:', error);
            }
        });
    </script>
@endpush
