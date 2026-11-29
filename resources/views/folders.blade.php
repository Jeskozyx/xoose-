{{--
    ==========================================================================
    Halaman Folders Detail - Galeri Tangkapan Layar (hasil_ss) Realtime
    Terkonfigurasi Terisolasi per User (user_name)
    Path: resources/views/folders.blade.php
    Extends: layouts.app (memuat sidebar, vite css/js, dll.)
    ==========================================================================
--}}

@extends('layouts.app')

@section('title', config('app.name', 'Xoose') . ' - Folders (' . $folderName . ')')

@php
    $activeMenu = 'folders';
    $folders = $folders ?? [];
    $screenshots = $screenshots ?? [];
    $activeWindows = $activeWindows ?? [];
    $isAllFolders = ($folderName === 'all' || $folderName === 'hasil_ss');
    $displayFolderTitle = $isAllFolders ? 'Semua User' : $folderName;
    $totalAllFolderItems = collect($folders)->sum(fn ($f) => (int) ($f['items'] ?? 0));

    $rawSupabaseUrl = trim((string) config('services.supabase.url', ''));
    $supabaseConfigured = $rawSupabaseUrl !== ''
        && filter_var($rawSupabaseUrl, FILTER_VALIDATE_URL) !== false
        && trim((string) config('services.supabase.key', '')) !== '';

    $normalizedSsStatus = strtolower(trim((string) ($folderSsStatus ?? 'active')));
    $headerStatusDot = match ($normalizedSsStatus) {
        'failed', 'error', 'offline' => 'bg-[#B5143E]',
        'pending', 'paused', 'warning' => 'bg-[#A65F0A]',
        default => 'bg-[#127448]',
    };

    $fallbackPreviewDataUri = "data:image/svg+xml;charset=UTF-8," . rawurlencode(
        '<svg xmlns="http://www.w3.org/2000/svg" width="640" height="360" viewBox="0 0 640 360">'
        . '<rect width="640" height="360" fill="#11161C"/>'
        . '<text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#CBD5E1" font-family="ui-monospace, monospace" font-size="16">No Preview</text>'
        . '</svg>'
    );
@endphp

@push('styles')
    <style>
        .screenshot-img-wrapper {
            aspect-ratio: 16 / 9;
        }

        .filter-dropdown-menu {
            transform-origin: top right;
            transition: opacity 0.14s ease, transform 0.14s ease;
        }

        #lightbox-modal {
            transition: opacity 0.18s ease, visibility 0.18s ease;
        }

        #lightbox-modal.is-hidden {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }
    </style>
@endpush

@section('content')
    {{-- =====================================================================
         TOP BAR - Responsif Emerald Studio (zero overflow di mobile 390px+)
         ===================================================================== --}}
    <header class="shrink-0 bg-white/95 border-b border-[#E2E7EE] px-4 sm:px-6 lg:px-8 py-2.5 sm:py-3">
        <div class="max-w-[1360px] mx-auto flex flex-wrap lg:flex-nowrap items-center justify-between gap-2.5 lg:gap-4">
            {{-- Kiri: Sidebar Trigger + Breadcrumb --}}
            <div class="order-1 flex items-center gap-2.5 min-w-0">
                <button
                    type="button"
                    data-sidebar-toggle
                    data-sidebar-reopen
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] lg:min-h-[40px] px-2.5 sm:px-3 rounded-xl border border-[#7C8794] bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] text-[#11161C] text-[13px] font-semibold transition-colors shrink-0"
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

                <nav class="hidden md:flex items-center gap-1.5 text-[13px] text-[#525D6B] shrink-0" aria-label="Breadcrumb">
                    <a href="{{ route('dashboard') }}" class="font-medium text-[#46505C] hover:text-[#146C43] transition-colors">Overview</a>
                    <span class="text-[#7C8794]" aria-hidden="true">/</span>
                    <span class="text-[#11161C] font-semibold truncate max-w-[160px]">{{ $displayFolderTitle }}</span>
                </nav>
            </div>

            {{-- Tengah (Baris penuh di mobile & tablet): Search Active Window / Filename --}}
            <div class="order-3 lg:order-2 w-full lg:flex-1 lg:max-w-[440px]">
                <label for="ss-search-input" class="sr-only">Cari active window atau nama file tangkapan layar</label>
                <div class="relative flex items-center w-full min-h-[44px] lg:min-h-[40px] rounded-xl bg-[#F6F8FA] border border-[#7C8794] px-3 gap-2 focus-within:bg-white focus-within:border-[#146C43] focus-within:ring-2 focus-within:ring-[#146C43]/15 transition-all">
                    <svg class="w-4 h-4 text-[#525D6B] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/>
                        <path d="M20 20L16.2 16.2"/>
                    </svg>
                    <input
                        id="ss-search-input"
                        type="text"
                        placeholder="Cari active window atau nama file..."
                        autocomplete="off"
                        class="w-full min-w-0 min-h-[44px] lg:min-h-[40px] py-2 bg-transparent text-[13.5px] text-[#11161C] placeholder-[#525D6B] focus:outline-none"
                    />
                    <button
                        type="button"
                        id="ss-search-clear-btn"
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

            {{-- Kanan: Switcher Dropdown + Realtime Count Pill + Cleanup --}}
            <div class="order-2 lg:order-3 flex items-center gap-1.5 sm:gap-2 shrink-0">
                {{-- Switcher User / Folder Dropdown --}}
                <div class="relative filter-dropdown" data-dropdown="user-switch">
                    <button
                        type="button"
                        aria-haspopup="true"
                        aria-expanded="false"
                        class="filter-trigger inline-flex items-center gap-1.5 min-h-[44px] lg:min-h-[40px] px-2.5 sm:px-3 rounded-xl bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] border border-[#7C8794] text-[12.5px] sm:text-[13px] font-semibold text-[#11161C] transition-colors"
                        title="Ganti folder pengguna"
                    >
                        <svg class="w-4 h-4 text-[#146C43] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                        </svg>
                        <span class="max-w-[82px] sm:max-w-[130px] truncate">{{ $displayFolderTitle }}</span>
                        <svg class="w-3.5 h-3.5 text-[#525D6B] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M6 9l6 6 6-6"/>
                        </svg>
                    </button>
                    <div class="filter-dropdown-menu hidden absolute right-0 mt-1.5 w-60 bg-white rounded-2xl border border-[#E2E7EE] shadow-[0_12px_28px_-12px_rgba(17,22,28,0.22)] py-1.5 z-30">
                        <div class="px-3.5 py-1.5 text-[11px] font-semibold text-[#525D6B]">
                            User Folders
                        </div>
                        <div class="max-h-60 overflow-y-auto px-1.5 space-y-0.5">
                            @foreach ($folders as $f)
                                <a
                                    href="{{ route('folders.index', ['folder' => $f['title']]) }}"
                                    @if ($folderName === $f['title']) aria-current="page" @endif
                                    class="flex items-center justify-between gap-2 min-h-[40px] px-2.5 py-1.5 rounded-xl text-[13px] transition-colors {{ $folderName === $f['title'] ? 'bg-[#ECF7F1] font-semibold text-[#0D5636]' : 'text-[#46505C] hover:bg-[#F6F8FA] hover:text-[#11161C]' }}"
                                >
                                    <span class="truncate">{{ $f['title'] }}</span>
                                    <span class="font-mono text-[11.5px] tabular-nums shrink-0 {{ $folderName === $f['title'] ? 'text-[#0D5636]' : 'text-[#525D6B]' }}">{{ $f['items'] }}</span>
                                </a>
                            @endforeach
                        </div>
                        <div class="border-t border-[#EDF1F5] my-1.5"></div>
                        <div class="px-1.5">
                            <a
                                href="{{ route('folders.index', ['folder' => 'all']) }}"
                                @if ($isAllFolders) aria-current="page" @endif
                                class="flex items-center justify-between min-h-[40px] px-2.5 py-1.5 rounded-xl text-[13px] transition-colors {{ $isAllFolders ? 'bg-[#ECF7F1] font-semibold text-[#0D5636]' : 'text-[#46505C] hover:bg-[#F6F8FA] hover:text-[#11161C]' }}"
                            >
                                <span>Semua User (All)</span>
                                <span class="font-mono text-[11.5px] tabular-nums">{{ $totalAllFolderItems }}</span>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Status Realtime & Jumlah Screenshot --}}
                <div
                    id="realtime-status-pill"
                    class="inline-flex items-center gap-1.5 sm:gap-2 min-h-[44px] lg:min-h-[40px] px-2.5 sm:px-3 rounded-xl border text-[12px] sm:text-[12.5px] font-semibold {{ $supabaseConfigured ? 'bg-[#ECF7F1] border-[#A7D9BF] text-[#0D5636]' : 'bg-[#FEF7E6] border-[#E7C87E] text-[#8A4B08]' }}"
                    title="{{ $supabaseConfigured ? 'Supabase Realtime aktif untuk tabel hasil_ss' : 'Konfigurasi Supabase belum aktif' }}"
                >
                    <span class="w-2 h-2 rounded-full shrink-0 {{ $supabaseConfigured ? 'bg-[#127448]' : 'bg-[#A65F0A]' }}" aria-hidden="true"></span>
                    <span id="ss-total-count" class="font-mono tabular-nums">{{ count($screenshots) }} ss</span>
                </div>

                {{-- Bersihkan Resource Supabase --}}
                <button
                    type="button"
                    onclick="openCleanupModal('{{ !$isAllFolders ? $folderName : '' }}')"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] min-w-[44px] lg:min-h-[40px] px-2.5 sm:px-3 rounded-xl border border-[#7C8794] hover:border-[#C9244F] bg-white hover:bg-[#FFF1F4] active:bg-[#FFE4EB] text-[#11161C] hover:text-[#B5143E] text-[13px] font-semibold transition-colors"
                    title="Kelola dan bersihkan data screenshot di Supabase"
                    aria-label="Bersihkan data screenshot di Supabase"
                >
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    </svg>
                    <span class="hidden sm:inline">Bersihkan</span>
                </button>
            </div>
        </div>
    </header>

    {{-- =====================================================================
         KONTEN UTAMA GALERI TANGKAPAN LAYAR (hasil_ss)
         ===================================================================== --}}
    <div class="flex-1 overflow-y-auto bg-[#F5F7F9]">
        <div class="max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-5 sm:space-y-6">

            {{-- Folder Switcher Pills (Quick Access antar User Folder) --}}
            @if (!empty($folders))
                <nav aria-label="Pilih folder pengguna" class="flex items-center gap-2 overflow-x-auto pb-1">
                    <a
                        href="{{ route('folders.index', ['folder' => 'all']) }}"
                        @if ($isAllFolders) aria-current="page" @endif
                        class="inline-flex items-center gap-2 shrink-0 min-h-[44px] sm:min-h-[38px] px-3.5 py-1.5 rounded-xl border text-[13px] font-semibold transition-colors {{ $isAllFolders ? 'bg-[#146C43] border-[#146C43] text-white shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)]' : 'bg-white border-[#D8E0E9] text-[#46505C] hover:border-[#146C43]/60 hover:text-[#11161C] hover:bg-[#F6F8FA]' }}"
                    >
                        <span>Semua User</span>
                        <span class="inline-flex items-center justify-center min-w-[22px] h-[20px] px-1.5 rounded-md font-mono text-[11px] font-semibold tabular-nums {{ $isAllFolders ? 'bg-[#0A4229]/65 text-white' : 'bg-[#F2F5F8] text-[#46505C]' }}">
                            {{ $totalAllFolderItems }}
                        </span>
                    </a>

                    @foreach ($folders as $f)
                        @php $isCurrentPill = (!$isAllFolders && $folderName === $f['title']); @endphp
                        <a
                            href="{{ route('folders.index', ['folder' => $f['title']]) }}"
                            @if ($isCurrentPill) aria-current="page" @endif
                            class="inline-flex items-center gap-2 shrink-0 min-h-[44px] sm:min-h-[38px] px-3.5 py-1.5 rounded-xl border text-[13px] font-semibold transition-colors {{ $isCurrentPill ? 'bg-[#146C43] border-[#146C43] text-white shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)]' : 'bg-white border-[#D8E0E9] text-[#46505C] hover:border-[#146C43]/60 hover:text-[#11161C] hover:bg-[#F6F8FA]' }}"
                        >
                            <span class="max-w-[160px] truncate">{{ $f['title'] }}</span>
                            <span class="inline-flex items-center justify-center min-w-[22px] h-[20px] px-1.5 rounded-md font-mono text-[11px] font-semibold tabular-nums {{ $isCurrentPill ? 'bg-[#0A4229]/65 text-white' : 'bg-[#F2F5F8] text-[#46505C]' }}">
                                {{ $f['items'] }}
                            </span>
                        </a>
                    @endforeach
                </nav>
            @endif

            {{-- Unified Header + Telemetry Metadata Panel --}}
            <section class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)]" aria-label="Detail Folder dan Filter">
                {{-- Row 1: Identitas Folder + Filter Toolbar --}}
                <div class="p-4 sm:px-6 sm:py-5 flex flex-col xl:flex-row xl:items-center justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h1 id="detail-user-name" class="text-[22px] sm:text-[26px] font-bold tracking-[-0.02em] text-[#11161C] leading-tight truncate">
                                {{ $displayFolderTitle }}
                            </h1>

                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[11.5px] font-semibold bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#127448] shrink-0" aria-hidden="true"></span>
                                <span>{{ $isAllFolders ? 'Semua Folder' : 'Terisolasi per User' }}</span>
                            </span>

                            @if (!empty($folderUserStatus))
                                @php $isPositiveStatus = in_array(strtolower($folderUserStatus), ['yes', 'active', 'success']); @endphp
                                <span id="detail-user-status" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11.5px] font-semibold border {{ $isPositiveStatus ? 'bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]' : 'bg-[#FEF7E6] text-[#8A4B08] border-[#E7C87E]' }}">
                                    <span>Respon: {{ $folderUserStatus }}</span>
                                </span>
                            @endif
                        </div>

                        <p class="text-[13px] text-[#46505C] mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 leading-relaxed">
                            @if (!$isAllFolders)
                                <span>Stream <code class="font-mono text-[12px] px-1.5 py-0.5 rounded bg-[#F2F5F8] text-[#11161C]">hasil_ss</code> terfilter khusus <strong class="font-semibold text-[#11161C]">{{ $folderName }}</strong></span>
                            @else
                                <span>Menampilkan seluruh tangkapan layar dari tabel <code class="font-mono text-[12px] px-1.5 py-0.5 rounded bg-[#F2F5F8] text-[#11161C]">hasil_ss</code></span>
                            @endif

                            @if (!empty($userResponse['tanggal_date']))
                                <span class="text-[#7C8794]" aria-hidden="true">|</span>
                                <span>Tanggal target: <span class="font-mono font-medium text-[#11161C]">{{ $userResponse['tanggal_date'] }}</span></span>
                            @endif
                        </p>
                    </div>

                    {{-- Filter Controls --}}
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        {{-- Filter: Active Window --}}
                        <div class="relative filter-dropdown" data-filter="window">
                            <button
                                type="button"
                                aria-haspopup="listbox"
                                aria-expanded="false"
                                class="filter-trigger inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[38px] px-3 rounded-xl bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] border border-[#7C8794] text-[12.5px] transition-colors"
                            >
                                <span class="text-[#525D6B]">Window:</span>
                                <span class="filter-value font-semibold text-[#11161C] max-w-[110px] truncate">All</span>
                                <svg class="w-3.5 h-3.5 text-[#525D6B] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M6 9l6 6 6-6"/>
                                </svg>
                            </button>
                            <div class="filter-dropdown-menu hidden absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-60 max-h-64 overflow-y-auto bg-white rounded-2xl border border-[#E2E7EE] shadow-[0_12px_28px_-12px_rgba(17,22,28,0.22)] p-1.5 z-30 space-y-0.5">
                                <button type="button" data-value="All" class="filter-option w-full text-left min-h-[38px] px-2.5 py-1.5 rounded-xl text-[12.5px] font-semibold bg-[#ECF7F1] text-[#0D5636] hover:bg-[#ECF7F1] transition-colors">
                                    All Windows
                                </button>
                                @foreach ($activeWindows as $w)
                                    <button type="button" data-value="{{ $w }}" class="filter-option w-full text-left min-h-[38px] px-2.5 py-1.5 rounded-xl text-[12.5px] text-[#46505C] hover:bg-[#F6F8FA] hover:text-[#11161C] truncate transition-colors" title="{{ $w }}">
                                        {{ $w }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Filter: Status --}}
                        <div class="relative filter-dropdown" data-filter="status">
                            <button
                                type="button"
                                aria-haspopup="listbox"
                                aria-expanded="false"
                                class="filter-trigger inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[38px] px-3 rounded-xl bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] border border-[#7C8794] text-[12.5px] transition-colors"
                            >
                                <span class="text-[#525D6B]">Status:</span>
                                <span class="filter-value font-semibold text-[#11161C]">All</span>
                                <svg class="w-3.5 h-3.5 text-[#525D6B] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M6 9l6 6 6-6"/>
                                </svg>
                            </button>
                            <div class="filter-dropdown-menu hidden absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-40 bg-white rounded-2xl border border-[#E2E7EE] shadow-[0_12px_28px_-12px_rgba(17,22,28,0.22)] p-1.5 z-30 space-y-0.5">
                                @foreach (['All', 'success', 'pending', 'failed'] as $opt)
                                    <button type="button" data-value="{{ $opt }}" class="filter-option w-full text-left min-h-[38px] px-2.5 py-1.5 rounded-xl text-[12.5px] transition-colors {{ $opt === 'All' ? 'font-semibold bg-[#ECF7F1] text-[#0D5636]' : 'text-[#46505C] hover:bg-[#F6F8FA] hover:text-[#11161C]' }}">
                                        {{ ucfirst($opt) }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Filter: Sorting --}}
                        <div class="relative filter-dropdown" data-filter="sort">
                            <button
                                type="button"
                                aria-haspopup="listbox"
                                aria-expanded="false"
                                class="filter-trigger inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[38px] px-3 rounded-xl bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] border border-[#7C8794] text-[12.5px] transition-colors"
                            >
                                <span class="text-[#525D6B]">Urutan:</span>
                                <span class="filter-value font-semibold text-[#11161C]">Terbaru</span>
                                <svg class="w-3.5 h-3.5 text-[#525D6B] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M6 9l6 6 6-6"/>
                                </svg>
                            </button>
                            <div class="filter-dropdown-menu hidden absolute right-0 mt-1.5 w-48 bg-white rounded-2xl border border-[#E2E7EE] shadow-[0_12px_28px_-12px_rgba(17,22,28,0.22)] p-1.5 z-30 space-y-0.5">
                                <button type="button" data-value="newest" data-label="Terbaru" class="filter-option w-full text-left min-h-[38px] px-2.5 py-1.5 rounded-xl text-[12.5px] font-semibold bg-[#ECF7F1] text-[#0D5636] transition-colors">
                                    Terbaru (ID Desc)
                                </button>
                                <button type="button" data-value="oldest" data-label="Terlama" class="filter-option w-full text-left min-h-[38px] px-2.5 py-1.5 rounded-xl text-[12.5px] text-[#46505C] hover:bg-[#F6F8FA] hover:text-[#11161C] transition-colors">
                                    Terlama (ID Asc)
                                </button>
                            </div>
                        </div>

                        {{-- Reset Filter --}}
                        <button
                            type="button"
                            id="reset-ss-filters"
                            title="Reset semua filter"
                            aria-label="Reset semua filter"
                            class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] sm:min-w-[38px] sm:min-h-[38px] rounded-xl bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] border border-[#7C8794] text-[#46505C] hover:text-[#11161C] transition-colors"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 12a9 9 0 1 0 3-6.7L3 8"/>
                                <path d="M3 3v5h5"/>
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Row 2: Segmented Metadata Strip (Device Name, Resolution, Status) --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 border-t border-[#EDF1F5] bg-[#F6F8FA] rounded-b-2xl divide-y sm:divide-y-0 sm:divide-x divide-[#EDF1F5]">
                    <div class="px-5 sm:px-6 py-3 flex items-center justify-between gap-3">
                        <span class="text-[12px] font-semibold text-[#525D6B]">Device Name</span>
                        <span id="detail-device-name" class="font-mono text-[12.5px] font-semibold text-[#11161C] truncate transition-colors" title="{{ $folderDeviceName ?? 'Menunggu koneksi device...' }}">
                            {{ $folderDeviceName ?? 'Menunggu...' }}
                        </span>
                    </div>

                    <div class="px-5 sm:px-6 py-3 flex items-center justify-between gap-3">
                        <span class="text-[12px] font-semibold text-[#525D6B]">Resolution</span>
                        <span id="detail-resolution" class="font-mono text-[12.5px] font-semibold text-[#11161C] tabular-nums truncate transition-colors" title="{{ $folderResolution ?? 'Menunggu resolusi...' }}">
                            {{ $folderResolution ?? 'Menunggu...' }}
                        </span>
                    </div>

                    <div class="px-5 sm:px-6 py-3 flex items-center justify-between gap-3">
                        <span class="text-[12px] font-semibold text-[#525D6B]">Status</span>
                        <span class="inline-flex items-center gap-1.5 min-w-0">
                            <span id="detail-ss-status-dot" class="w-2 h-2 rounded-full shrink-0 {{ $headerStatusDot }}" aria-hidden="true"></span>
                            <span id="detail-ss-status" class="text-[12.5px] font-semibold capitalize text-[#11161C] truncate transition-colors">
                                {{ $folderSsStatus ?? 'Active' }}
                            </span>
                        </span>
                    </div>
                </div>
            </section>

            {{-- =================================================================
                 GRID GALLERY SCREENSHOTS
                 ================================================================= --}}
            @php
                $hasDriveMedia = collect($screenshots)->contains(function ($row) {
                    $sp = (string) ($row['storage_path'] ?? '');
                    $url = (string) ($row['image_url'] ?? '');
                    return str_starts_with($sp, 'gdrive://') || str_contains($url, '/remote/media/gdrive/');
                });
            @endphp
            @if ($hasDriveMedia && !auth()->check())
                <div class="mb-4 p-4 rounded-2xl border border-[#E7C87E] bg-[#FEF7E6] flex flex-wrap items-center justify-between gap-3">
                    <div class="text-[13px] text-[#703C05] leading-relaxed">
                        Sebagian screenshot tersimpan di <strong>Google Drive</strong> melalui proxy terautentikasi. Login sebagai admin agar thumbnail dapat dimuat.
                    </div>
                    <a
                        href="{{ route('login') }}"
                        class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[38px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] text-white text-[12.5px] font-semibold transition-colors shrink-0"
                    >
                        Login Admin
                    </a>
                </div>
            @endif
            <section aria-labelledby="screenshots-gallery-heading">
                <h2 id="screenshots-gallery-heading" class="sr-only">Daftar Tangkapan Layar</h2>

                <div
                    id="screenshots-grid"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4"
                >
                    @forelse ($screenshots as $ss)
                        @php
                            $imgUrl = $ss['image_url'] ?? '';
                            $filename = $ss['filename'] ?? ('screenshot_' . $ss['id'] . '.png');
                            $activeWindow = !empty(trim((string) ($ss['active_window'] ?? ''))) ? $ss['active_window'] : 'General Desktop';
                            $resolution = $ss['resolution'] ?? '1920x1080';
                            $fileSize = isset($ss['file_size_kb']) ? number_format((float) $ss['file_size_kb'], 1) . ' KB' : '-';
                            $ssUser = $ss['user_name'] ?? 'unknown';

                            $createdAt = !empty($ss['created_at'])
                                ? \Illuminate\Support\Carbon::parse($ss['created_at'])->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i:s') . ' WIB'
                                : '-';
                            $fullDateTip = !empty($ss['created_at'])
                                ? \Illuminate\Support\Carbon::parse($ss['created_at'])->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y - H:i:s') . ' WIB'
                                : '-';
                            $status = strtolower($ss['status'] ?? 'success');
                            $statusDot = match ($status) {
                                'success' => 'bg-[#127448]',
                                'pending' => 'bg-[#A65F0A]',
                                'failed'  => 'bg-[#B5143E]',
                                default   => 'bg-[#525D6B]',
                            };
                        @endphp

                        <article
                            class="screenshot-card dashboard-card-interactive group bg-white rounded-2xl border border-[#E2E7EE] shadow-[0_1px_2px_rgba(17,22,28,0.03)] hover:border-[#146C43]/65 hover:shadow-[0_10px_24px_-14px_rgba(17,22,28,0.18)] overflow-hidden flex flex-col"
                            data-id="{{ $ss['id'] }}"
                            data-filename="{{ strtolower($filename) }}"
                            data-filename-raw="{{ $filename }}"
                            data-window="{{ strtolower($activeWindow) }}"
                            data-window-raw="{{ $activeWindow }}"
                            data-user="{{ strtolower($ssUser) }}"
                            data-status="{{ $status }}"
                            data-img="{{ $imgUrl }}"
                            data-resolution="{{ $resolution }}"
                            data-size="{{ $fileSize }}"
                            data-date="{{ $createdAt }}"
                        >
                            {{-- Thumbnail Preview Trigger (Native Button untuk Keyboard & Focus Return) --}}
                            <button
                                type="button"
                                data-preview-trigger
                                aria-label="Perbesar tangkapan layar {{ $activeWindow }} ({{ $filename }})"
                                class="relative block screenshot-img-wrapper w-full bg-[#11161C] overflow-hidden border-b border-[#EDF1F5] text-left focus-visible:outline-2 focus-visible:outline-[#146C43] focus-visible:outline-offset-[-2px]"
                            >
                                @if (!empty($imgUrl))
                                    <img
                                        src="{{ $imgUrl }}"
                                        alt="Tangkapan layar {{ $activeWindow }} - {{ $filename }}"
                                        width="640"
                                        height="360"
                                        loading="lazy"
                                        class="w-full h-full object-cover object-top"
                                        onerror="this.onerror=null; this.src='{{ $fallbackPreviewDataUri }}';"
                                    />
                                @else
                                    <span class="w-full h-full flex items-center justify-center text-[#CBD5E1] text-[12px] font-mono">
                                        No preview
                                    </span>
                                @endif

                                {{-- Hover/Focus Preview Pill --}}
                                <span class="absolute inset-0 bg-[#11161C]/40 opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 transition-opacity flex items-center justify-center" aria-hidden="true">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white text-[#11161C] text-[12px] font-semibold shadow-sm">
                                        <svg class="w-3.5 h-3.5 text-[#146C43]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                            <circle cx="11" cy="11" r="8"/>
                                            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                                        </svg>
                                        <span>Perbesar</span>
                                    </span>
                                </span>

                                {{-- Resolusi --}}
                                <span class="absolute bottom-2 right-2 inline-flex items-center px-2 py-0.5 rounded-md bg-[#11161C]/80 text-white font-mono text-[10.5px] font-medium tabular-nums">
                                    {{ $resolution }}
                                </span>
                            </button>

                            {{-- Card Body --}}
                            <div class="p-3.5 sm:p-4 flex-1 flex flex-col justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="text-[13.5px] font-semibold text-[#11161C] group-hover:text-[#146C43] transition-colors truncate" title="{{ $activeWindow }}">
                                        {{ $activeWindow }}
                                    </h3>
                                    <p class="font-mono text-[11.5px] text-[#525D6B] truncate mt-0.5" title="{{ $filename }}">
                                        {{ $filename }}
                                    </p>
                                </div>

                                <div class="pt-2.5 border-t border-[#EDF1F5] flex items-center justify-between gap-2 text-[11.5px] text-[#46505C]">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        <span class="w-2 h-2 rounded-full shrink-0 {{ $statusDot }}" title="Status: {{ $status }}" aria-hidden="true"></span>
                                        <span class="sr-only">Status {{ $status }}:</span>
                                        <span class="truncate tabular-nums" title="{{ $fullDateTip }}">{{ $createdAt }}</span>
                                    </div>

                                    <div class="flex items-center gap-1 shrink-0">
                                        <span class="font-mono text-[11px] font-medium text-[#46505C] tabular-nums">{{ $fileSize }}</span>
                                        @if (!empty($imgUrl))
                                            <button
                                                type="button"
                                                class="copy-url-btn inline-flex items-center justify-center w-11 h-11 sm:w-8 sm:h-8 -my-2 sm:my-0 rounded-lg hover:bg-[#ECF7F1] text-[#46505C] hover:text-[#146C43] transition-colors"
                                                data-url="{{ $imgUrl }}"
                                                title="Salin URL gambar"
                                                aria-label="Salin URL gambar {{ $filename }}"
                                            >
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"/>
                                                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                                                </svg>
                                            </button>
                                        @endif
                                        @if (!empty($ss['id']) && is_numeric($ss['id']))
                                            <button
                                                type="button"
                                                class="delete-ss-btn inline-flex items-center justify-center w-11 h-11 sm:w-8 sm:h-8 -my-2 -mr-2 sm:my-0 sm:mr-0 rounded-lg hover:bg-[#FFF1F4] text-[#525D6B] hover:text-[#B5143E] transition-colors"
                                                data-id="{{ $ss['id'] }}"
                                                data-delete-url="{{ route('builder.resources.screenshots.destroy', ['id' => (int) $ss['id']]) }}"
                                                title="Hapus screenshot ini"
                                                aria-label="Hapus screenshot {{ $filename }}"
                                            >
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <polyline points="3 6 5 6 21 6"/>
                                                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                                    <path d="M10 11v6"/>
                                                    <path d="M14 11v6"/>
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div id="ss-initial-empty" class="col-span-full py-12 px-6 text-center rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)]">
                            <div class="w-12 h-12 mx-auto rounded-2xl {{ $supabaseConfigured ? 'bg-[#ECF7F1] text-[#146C43]' : 'bg-[#FEF7E6] text-[#8A4B08]' }} flex items-center justify-center mb-3.5" aria-hidden="true">
                                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="3" width="18" height="18" rx="2.5"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <polyline points="21 15 16 10 5 21"/>
                                </svg>
                            </div>
                            <h3 class="text-[16px] font-bold text-[#11161C]">
                                Belum ada tangkapan layar untuk {{ $displayFolderTitle }}
                            </h3>
                            <p class="text-[13.5px] text-[#46505C] mt-1.5 max-w-md mx-auto leading-relaxed">
                                @if ($supabaseConfigured)
                                    Folder ini terisolasi per user. Saat klien LoveYou mengunggah screenshot baru ke <code class="font-mono text-[12px] px-1.5 py-0.5 rounded bg-[#F2F5F8] text-[#11161C]">hasil_ss</code>, gambar akan langsung muncul di sini secara realtime.
                                @else
                                    Integrasi Supabase belum dikonfigurasi pada server ini. Lengkapi URL dan API key Supabase untuk memuat stream tangkapan layar.
                                @endif
                            </p>
                            <div class="mt-4 flex flex-wrap items-center justify-center gap-2.5">
                                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full border text-[12px] font-semibold {{ $supabaseConfigured ? 'bg-[#ECF7F1] border-[#A7D9BF] text-[#0D5636]' : 'bg-[#FEF7E6] border-[#E7C87E] text-[#8A4B08]' }}">
                                    <span class="w-2 h-2 rounded-full {{ $supabaseConfigured ? 'bg-[#127448]' : 'bg-[#A65F0A]' }}" aria-hidden="true"></span>
                                    <span>{{ $supabaseConfigured ? 'Menunggu stream Supabase Realtime' : 'Menunggu konfigurasi Supabase' }}</span>
                                </span>
                                <a
                                    href="{{ route('dashboard') }}"
                                    class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[38px] px-4 rounded-xl border border-[#7C8794] bg-white hover:bg-[#F6F8FA] text-[#11161C] text-[13px] font-semibold transition-colors"
                                >
                                    Kembali ke Overview
                                </a>
                            </div>
                        </div>
                    @endforelse
                </div>

                {{-- State Kosong Hasil Filter --}}
                <div id="ss-empty-state" class="hidden py-10 px-6 text-center rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] mt-4">
                    <p class="text-[15px] font-bold text-[#11161C]">Tidak ada screenshot yang cocok dengan filter</p>
                    <p class="text-[13px] text-[#46505C] mt-1">Sesuaikan kata kunci pencarian atau kembalikan semua filter ke awal.</p>
                    <button
                        type="button"
                        id="empty-reset-ss-filters"
                        class="mt-4 inline-flex items-center justify-center min-h-[44px] px-4 rounded-xl border border-[#7C8794] bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] text-[13px] font-semibold text-[#11161C] transition-colors"
                    >
                        Reset Semua Filter
                    </button>
                </div>
            </section>
        </div>
    </div>

    {{-- =====================================================================
         LIGHTBOX MODAL PREVIEW SCREENSHOT (Escape + Navigasi Panah + Focus Return)
         ===================================================================== --}}
    <div
        id="lightbox-modal"
        class="fixed inset-0 z-50 bg-[#11161C]/92 backdrop-blur-[2px] flex items-center justify-center p-4 sm:p-6 is-hidden"
        role="dialog"
        aria-modal="true"
        aria-labelledby="lb-window"
        aria-hidden="true"
    >
        <div class="relative max-w-5xl w-full max-h-[92dvh] flex flex-col">
            {{-- Top Info Bar --}}
            <div class="flex items-center justify-between gap-3 pb-3 text-white">
                <div class="min-w-0">
                    <div id="lb-window" class="text-[15px] font-semibold text-white truncate">Window Title</div>
                    <div id="lb-meta" class="font-mono text-[12px] text-[#CBD5E1] mt-0.5 tabular-nums truncate">1920x1080 | 0 KB | WIB</div>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                    <button
                        type="button"
                        id="lb-prev"
                        class="inline-flex items-center justify-center w-11 h-11 sm:w-9 sm:h-9 rounded-xl bg-white/12 hover:bg-white/22 active:bg-white/30 border border-white/20 text-white transition-colors"
                        title="Sebelumnya (Panah Kiri)"
                        aria-label="Screenshot sebelumnya"
                    >
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 18l-6-6 6-6"/>
                        </svg>
                    </button>
                    <button
                        type="button"
                        id="lb-next"
                        class="inline-flex items-center justify-center w-11 h-11 sm:w-9 sm:h-9 rounded-xl bg-white/12 hover:bg-white/22 active:bg-white/30 border border-white/20 text-white transition-colors"
                        title="Berikutnya (Panah Kanan)"
                        aria-label="Screenshot berikutnya"
                    >
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 18l6-6-6-6"/>
                        </svg>
                    </button>
                    <button
                        type="button"
                        id="lightbox-close"
                        class="inline-flex items-center justify-center w-11 h-11 sm:w-9 sm:h-9 rounded-xl bg-white/12 hover:bg-white/22 active:bg-white/30 border border-white/20 text-white transition-colors ml-1"
                        title="Tutup preview (Esc)"
                        aria-label="Tutup preview"
                    >
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6L6 18M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Frame Gambar --}}
            <div class="relative w-full rounded-2xl overflow-hidden border border-white/15 bg-[#0B0F14] flex items-center justify-center max-h-[72dvh]">
                <img
                    id="lb-image"
                    src=""
                    alt="Preview tangkapan layar"
                    width="1280"
                    height="720"
                    class="max-w-full max-h-[72dvh] object-contain"
                />
            </div>

            {{-- Bottom Action Bar --}}
            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 text-[12px] text-[#CBD5E1]">
                <span id="lb-filename" class="font-mono truncate max-w-full sm:max-w-[55%]">filename.png</span>
                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        id="lb-copy-url"
                        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[38px] px-3.5 rounded-xl bg-white/12 hover:bg-white/22 active:bg-white/30 border border-white/20 text-white text-[12.5px] font-semibold transition-colors"
                    >
                        Salin URL
                    </button>
                    <a
                        id="lb-open-raw"
                        href="#"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[38px] px-3.5 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[12.5px] font-semibold transition-colors"
                    >
                        <span>Buka Asli</span>
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                            <polyline points="15 3 21 3 21 9"/>
                            <line x1="10" y1="14" x2="21" y2="3"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </div>

    @include('builder.partials.cleanup-modal')
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const currentFolder = @json($folderName);
            const fallbackPreviewDataUri = @json($fallbackPreviewDataUri);
            const searchInput = document.getElementById('ss-search-input');
            const searchClearBtn = document.getElementById('ss-search-clear-btn');
            const grid = document.getElementById('screenshots-grid');
            let cards = Array.from(document.querySelectorAll('.screenshot-card'));
            const emptyState = document.getElementById('ss-empty-state');
            const dropdowns = document.querySelectorAll('.filter-dropdown');
            const resetBtn = document.getElementById('reset-ss-filters');
            const emptyResetBtn = document.getElementById('empty-reset-ss-filters');
            const countBadge = document.getElementById('ss-total-count');

            // Lightbox Modal
            const lightbox = document.getElementById('lightbox-modal');
            const lbImage = document.getElementById('lb-image');
            const lbWindow = document.getElementById('lb-window');
            const lbMeta = document.getElementById('lb-meta');
            const lbFilename = document.getElementById('lb-filename');
            const lbOpenRaw = document.getElementById('lb-open-raw');
            const lbCopyUrl = document.getElementById('lb-copy-url');
            const lbPrev = document.getElementById('lb-prev');
            const lbNext = document.getElementById('lb-next');
            const lbClose = document.getElementById('lightbox-close');
            let currentLightboxCard = null;
            let lastLightboxTrigger = null;

            const filters = {
                query: '',
                window: 'all',
                status: 'all',
                sort: 'newest',
            };

            const escapeHtml = (str) => String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            const formatWIB = (isoStr) => {
                if (!isoStr) return '-';
                try {
                    const d = new Date(isoStr);
                    const parts = new Intl.DateTimeFormat('id-ID', {
                        timeZone: 'Asia/Jakarta',
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false,
                    }).formatToParts(d);

                    const day = parts.find((p) => p.type === 'day')?.value || '';
                    const month = parts.find((p) => p.type === 'month')?.value || '';
                    const year = parts.find((p) => p.type === 'year')?.value || '';
                    const hour = parts.find((p) => p.type === 'hour')?.value || '00';
                    const minute = parts.find((p) => p.type === 'minute')?.value || '00';
                    const second = parts.find((p) => p.type === 'second')?.value || '00';

                    return `${day} ${month} ${year}, ${hour}:${minute}:${second} WIB`;
                } catch {
                    return isoStr;
                }
            };

            const notify = (msg) => {
                let box = document.getElementById('app-toast');
                if (!box) {
                    box = document.createElement('div');
                    box.id = 'app-toast';
                    box.setAttribute('role', 'status');
                    box.setAttribute('aria-live', 'polite');
                    box.className = 'fixed bottom-5 right-5 z-50 px-3.5 py-2.5 rounded-xl bg-[#11161C] text-white text-[12.5px] font-medium shadow-lg border border-white/15 transition-all duration-200 opacity-0 translate-y-2 pointer-events-none';
                    document.body.appendChild(box);
                }
                box.textContent = msg;
                box.classList.remove('opacity-0', 'translate-y-2');
                clearTimeout(box._timer);
                box._timer = setTimeout(() => {
                    box.classList.add('opacity-0', 'translate-y-2');
                }, 3000);
            };

            const syncSearchClear = () => {
                if (!searchClearBtn || !searchInput) return;
                const hasQuery = searchInput.value.trim().length > 0;
                searchClearBtn.classList.toggle('hidden', !hasQuery);
                searchClearBtn.classList.toggle('inline-flex', hasQuery);
            };

            const applyFilters = () => {
                const q = filters.query.toLowerCase().trim();
                let visibleCount = 0;

                const sortedCards = [...cards].sort((a, b) => {
                    const idA = Number(a.dataset.id || 0);
                    const idB = Number(b.dataset.id || 0);
                    return filters.sort === 'oldest' ? idA - idB : idB - idA;
                });

                sortedCards.forEach((card) => grid.appendChild(card));

                sortedCards.forEach((card) => {
                    const fn = card.dataset.filename || '';
                    const win = card.dataset.window || '';
                    const st = card.dataset.status || '';

                    const matchQuery = !q || fn.includes(q) || win.includes(q);
                    const matchWindow = filters.window === 'all' || win === filters.window;
                    const matchStatus = filters.status === 'all' || st === filters.status;

                    const isVisible = matchQuery && matchWindow && matchStatus;
                    card.classList.toggle('hidden', !isVisible);
                    if (isVisible) visibleCount++;
                });

                if (emptyState) {
                    emptyState.classList.toggle('hidden', cards.length === 0 || visibleCount > 0);
                }
            };

            if (searchInput) {
                searchInput.addEventListener('input', (e) => {
                    filters.query = e.target.value;
                    syncSearchClear();
                    applyFilters();
                });
            }

            if (searchClearBtn && searchInput) {
                searchClearBtn.addEventListener('click', () => {
                    searchInput.value = '';
                    filters.query = '';
                    syncSearchClear();
                    applyFilters();
                    searchInput.focus();
                });
            }

            const closeAllDropdowns = () => {
                dropdowns.forEach((dd) => {
                    const menu = dd.querySelector('.filter-dropdown-menu');
                    const trigger = dd.querySelector('.filter-trigger');
                    if (menu) menu.classList.add('hidden');
                    if (trigger) trigger.setAttribute('aria-expanded', 'false');
                });
            };

            const setActiveOptionStyle = (menu, activeBtn) => {
                menu.querySelectorAll('.filter-option').forEach((b) => {
                    b.classList.remove('font-semibold', 'bg-[#ECF7F1]', 'text-[#0D5636]');
                    b.classList.add('text-[#46505C]');
                });
                if (activeBtn) {
                    activeBtn.classList.remove('text-[#46505C]');
                    activeBtn.classList.add('font-semibold', 'bg-[#ECF7F1]', 'text-[#0D5636]');
                }
            };

            dropdowns.forEach((dd) => {
                const trigger = dd.querySelector('.filter-trigger');
                const menu = dd.querySelector('.filter-dropdown-menu');
                const valLabel = dd.querySelector('.filter-value');
                const fKey = dd.dataset.filter;

                if (!trigger || !menu) return;

                trigger.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const isHidden = menu.classList.contains('hidden');
                    closeAllDropdowns();
                    if (isHidden) {
                        menu.classList.remove('hidden');
                        trigger.setAttribute('aria-expanded', 'true');
                    }
                });

                if (fKey && valLabel) {
                    menu.querySelectorAll('.filter-option').forEach((optBtn) => {
                        optBtn.addEventListener('click', (e) => {
                            e.stopPropagation();
                            const val = optBtn.dataset.value || 'All';
                            valLabel.textContent = optBtn.dataset.label || val;
                            filters[fKey] = val.toLowerCase();

                            setActiveOptionStyle(menu, optBtn);
                            closeAllDropdowns();
                            applyFilters();
                        });
                    });
                }
            });

            document.addEventListener('click', closeAllDropdowns);

            const resetAllFilters = () => {
                filters.query = '';
                filters.window = 'all';
                filters.status = 'all';
                filters.sort = 'newest';

                if (searchInput) searchInput.value = '';
                syncSearchClear();

                dropdowns.forEach((dd) => {
                    const valLabel = dd.querySelector('.filter-value');
                    const fKey = dd.dataset.filter;
                    const menu = dd.querySelector('.filter-dropdown-menu');
                    if (valLabel) {
                        valLabel.textContent = fKey === 'sort' ? 'Terbaru' : 'All';
                    }
                    if (menu && fKey) {
                        const defaultOpt = menu.querySelector('.filter-option');
                        if (defaultOpt) setActiveOptionStyle(menu, defaultOpt);
                    }
                });

                applyFilters();
                notify('Filter direset');
            };

            if (resetBtn) {
                resetBtn.addEventListener('click', resetAllFilters);
            }
            if (emptyResetBtn) {
                emptyResetBtn.addEventListener('click', resetAllFilters);
            }

            // Lightbox modal preview + navigasi antar screenshot + focus trap & return
            const getVisibleCards = () => Array.from(grid.querySelectorAll('.screenshot-card:not(.hidden)'));

            const getLightboxFocusables = () => {
                if (!lightbox) return [];
                return Array.from(
                    lightbox.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])')
                ).filter((el) => el.offsetParent !== null);
            };

            const openLightbox = (card, triggerEl = null) => {
                if (!lightbox || !card) return;
                const wasClosed = lightbox.classList.contains('is-hidden');
                if (wasClosed) {
                    lastLightboxTrigger = triggerEl || document.activeElement;
                }

                currentLightboxCard = card;
                const img = card.dataset.img || '';
                const win = card.dataset.windowRaw || card.dataset.window || 'Screenshot';
                const res = card.dataset.resolution || '';
                const size = card.dataset.size || '';
                const date = card.dataset.date || '';
                const filename = card.dataset.filenameRaw || card.dataset.filename || '';

                if (lbImage) {
                    lbImage.src = img || fallbackPreviewDataUri;
                    lbImage.alt = `Preview tangkapan layar ${win}`;
                }
                if (lbWindow) lbWindow.textContent = win;
                if (lbMeta) lbMeta.textContent = `${res} | ${size} | ${date}`;
                if (lbFilename) lbFilename.textContent = filename;
                if (lbOpenRaw) lbOpenRaw.href = img || '#';

                lightbox.classList.remove('is-hidden');
                lightbox.setAttribute('aria-hidden', 'false');

                if (wasClosed) {
                    requestAnimationFrame(() => {
                        lbClose?.focus();
                    });
                }
            };

            const navigateLightbox = (delta) => {
                if (!currentLightboxCard) return;
                const visible = getVisibleCards();
                if (visible.length <= 1) return;
                const idx = visible.indexOf(currentLightboxCard);
                if (idx === -1) return;
                const nextIdx = (idx + delta + visible.length) % visible.length;
                openLightbox(visible[nextIdx]);
            };

            const closeLightbox = () => {
                if (!lightbox || lightbox.classList.contains('is-hidden')) return;
                lightbox.classList.add('is-hidden');
                lightbox.setAttribute('aria-hidden', 'true');
                currentLightboxCard = null;

                if (lastLightboxTrigger && typeof lastLightboxTrigger.focus === 'function') {
                    lastLightboxTrigger.focus();
                }
                lastLightboxTrigger = null;
            };

            document.querySelectorAll('[data-preview-trigger]').forEach((triggerEl) => {
                triggerEl.addEventListener('click', () => {
                    const card = triggerEl.closest('.screenshot-card');
                    openLightbox(card, triggerEl);
                });
            });

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const deleteEndpointTemplate = @json(route('builder.resources.screenshots.destroy', ['id' => 999999999]));

            const handleDeleteScreenshot = async (btn) => {
                const ssId = btn.dataset.id || '';
                const url = btn.dataset.deleteUrl || '';
                const card = btn.closest('.screenshot-card');
                const filename = card?.dataset.filenameRaw || `screenshot #${ssId}`;
                if (!url || !card) return;
                if (!window.confirm(`Hapus permanen screenshot "${filename}" dari cloud?`)) return;

                btn.disabled = true;
                try {
                    const res = await fetch(url, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        credentials: 'same-origin',
                    });
                    const payload = await res.json().catch(() => ({}));
                    if (!res.ok || !payload.success) {
                        btn.disabled = false;
                        notify(payload.message || 'Gagal menghapus screenshot');
                        return;
                    }
                    if (currentLightboxCard === card) {
                        closeLightbox();
                    }
                    card.remove();
                    cards = cards.filter((c) => c !== card);
                    if (countBadge) {
                        countBadge.textContent = `${cards.length} ss`;
                    }
                    notify('Screenshot dihapus dari cloud');
                } catch {
                    btn.disabled = false;
                    notify('Gagal menghapus screenshot');
                }
            };

            document.querySelectorAll('.copy-url-btn').forEach((btn) => {
                btn.addEventListener('click', async (e) => {
                    e.stopPropagation();
                    const url = btn.dataset.url;
                    if (!url) return;
                    try {
                        await navigator.clipboard.writeText(url);
                        notify('URL gambar disalin');
                    } catch {
                        notify('Gagal menyalin URL');
                    }
                });
            });

            document.querySelectorAll('.delete-ss-btn').forEach((btn) => {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    handleDeleteScreenshot(btn);
                });
            });

            lbCopyUrl?.addEventListener('click', async () => {
                const url = currentLightboxCard?.dataset.img;
                if (!url) return;
                try {
                    await navigator.clipboard.writeText(url);
                    notify('URL gambar disalin');
                } catch {
                    notify('Gagal menyalin URL');
                }
            });

            lbPrev?.addEventListener('click', () => navigateLightbox(-1));
            lbNext?.addEventListener('click', () => navigateLightbox(1));
            lbClose?.addEventListener('click', closeLightbox);
            lightbox?.addEventListener('click', (e) => {
                if (e.target === lightbox) closeLightbox();
            });

            document.addEventListener('keydown', (e) => {
                const isLightboxOpen = lightbox && !lightbox.classList.contains('is-hidden');
                if (e.key === 'Escape') {
                    if (isLightboxOpen) {
                        e.preventDefault();
                        closeLightbox();
                    }
                    closeAllDropdowns();
                } else if (isLightboxOpen && e.key === 'Tab') {
                    const focusables = getLightboxFocusables();
                    if (focusables.length > 0) {
                        const first = focusables[0];
                        const last = focusables[focusables.length - 1];
                        if (e.shiftKey && document.activeElement === first) {
                            e.preventDefault();
                            last.focus();
                        } else if (!e.shiftKey && document.activeElement === last) {
                            e.preventDefault();
                            first.focus();
                        }
                    }
                } else if (isLightboxOpen && e.key === 'ArrowLeft') {
                    e.preventDefault();
                    navigateLightbox(-1);
                } else if (isLightboxOpen && e.key === 'ArrowRight') {
                    e.preventDefault();
                    navigateLightbox(1);
                } else if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k' && searchInput) {
                    e.preventDefault();
                    searchInput.focus();
                    searchInput.select();
                }
            });

            // =================================================================
            // REALTIME SCREENSHOT INSERTER (Supabase WebSocket + Auto-Poll)
            // =================================================================
            const insertNewCard = (ss) => {
                if (!ss || !ss.id) return;
                if (document.querySelector(`.screenshot-card[data-id="${ss.id}"]`)) return;

                if (currentFolder && currentFolder !== 'all' && currentFolder !== 'hasil_ss') {
                    const ssUser = (ss.user_name || '').trim().toLowerCase();
                    const targetUser = currentFolder.trim().toLowerCase();
                    if (ssUser !== targetUser) return;
                }

                // Hapus placeholder kosong awal jika ada
                document.getElementById('ss-initial-empty')?.remove();

                const filename = ss.filename || `screenshot_${ss.id}.png`;
                const activeWin = (ss.active_window || '').trim() || 'General Desktop';
                const res = ss.resolution || '1920x1080';
                const size = ss.file_size_kb ? `${Number(ss.file_size_kb).toFixed(1)} KB` : '-';
                const dateWIB = formatWIB(ss.created_at);
                const status = (ss.status || 'success').toLowerCase();
                const imgUrl = ss.image_url || '';

                const statusDot = status === 'success'
                    ? 'bg-[#127448]'
                    : (status === 'pending' ? 'bg-[#A65F0A]' : (status === 'failed' ? 'bg-[#B5143E]' : 'bg-[#525D6B]'));

                const safeFilename = escapeHtml(filename);
                const safeActiveWin = escapeHtml(activeWin);
                const safeRes = escapeHtml(res);
                const safeDate = escapeHtml(dateWIB);
                const safeImg = escapeHtml(imgUrl);

                const card = document.createElement('article');
                card.className = 'screenshot-card dashboard-card-interactive new-screenshot-highlight group bg-white rounded-2xl border border-[#E2E7EE] shadow-[0_1px_2px_rgba(17,22,28,0.03)] hover:border-[#146C43]/65 hover:shadow-[0_10px_24px_-14px_rgba(17,22,28,0.18)] overflow-hidden flex flex-col';
                card.dataset.id = ss.id;
                card.dataset.filename = filename.toLowerCase();
                card.dataset.filenameRaw = filename;
                card.dataset.window = activeWin.toLowerCase();
                card.dataset.windowRaw = activeWin;
                card.dataset.user = (ss.user_name || '').toLowerCase();
                card.dataset.status = status;
                card.dataset.img = imgUrl;
                card.dataset.resolution = res;
                card.dataset.size = size;
                card.dataset.date = dateWIB;

                card.innerHTML = `
                    <button type="button" data-preview-trigger aria-label="Perbesar tangkapan layar ${safeActiveWin} (${safeFilename})" class="relative block screenshot-img-wrapper w-full bg-[#11161C] overflow-hidden border-b border-[#EDF1F5] text-left focus-visible:outline-2 focus-visible:outline-[#146C43] focus-visible:outline-offset-[-2px]">
                        <img
                            src="${safeImg || fallbackPreviewDataUri}"
                            alt="Tangkapan layar ${safeActiveWin} - ${safeFilename}"
                            width="640"
                            height="360"
                            loading="lazy"
                            class="w-full h-full object-cover object-top"
                        />
                        <span class="absolute inset-0 bg-[#11161C]/40 opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 transition-opacity flex items-center justify-center" aria-hidden="true">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white text-[#11161C] text-[12px] font-semibold shadow-sm">
                                <svg class="w-3.5 h-3.5 text-[#146C43]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                    <circle cx="11" cy="11" r="8"/>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                                </svg>
                                <span>Perbesar</span>
                            </span>
                        </span>
                        <span class="absolute bottom-2 right-2 inline-flex items-center px-2 py-0.5 rounded-md bg-[#11161C]/80 text-white font-mono text-[10.5px] font-medium tabular-nums">
                            ${safeRes}
                        </span>
                    </button>
                    <div class="p-3.5 sm:p-4 flex-1 flex flex-col justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="text-[13.5px] font-semibold text-[#11161C] group-hover:text-[#146C43] transition-colors truncate" title="${safeActiveWin}">${safeActiveWin}</h3>
                            <p class="font-mono text-[11.5px] text-[#525D6B] truncate mt-0.5" title="${safeFilename}">${safeFilename}</p>
                        </div>
                        <div class="pt-2.5 border-t border-[#EDF1F5] flex items-center justify-between gap-2 text-[11.5px] text-[#46505C]">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="w-2 h-2 rounded-full shrink-0 ${statusDot}" title="Status: ${escapeHtml(status)}" aria-hidden="true"></span>
                                <span class="sr-only">Status ${escapeHtml(status)}:</span>
                                <span class="truncate tabular-nums" title="${safeDate}">${safeDate}</span>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <span class="font-mono text-[11px] font-medium text-[#46505C] tabular-nums">${escapeHtml(size)}</span>
                                ${imgUrl ? `
                                    <button
                                        type="button"
                                        class="copy-url-btn inline-flex items-center justify-center w-11 h-11 sm:w-8 sm:h-8 -my-2 sm:my-0 rounded-lg hover:bg-[#ECF7F1] text-[#46505C] hover:text-[#146C43] transition-colors"
                                        data-url="${safeImg}"
                                        title="Salin URL gambar"
                                        aria-label="Salin URL gambar ${safeFilename}"
                                    >
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect x="9" y="9" width="13" height="13" rx="2" ry="2"/>
                                            <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                                        </svg>
                                    </button>
                                ` : ''}
                                <button
                                    type="button"
                                    class="delete-ss-btn inline-flex items-center justify-center w-11 h-11 sm:w-8 sm:h-8 -my-2 -mr-2 sm:my-0 sm:mr-0 rounded-lg hover:bg-[#FFF1F4] text-[#525D6B] hover:text-[#B5143E] transition-colors"
                                    data-id="${escapeHtml(String(ss.id))}"
                                    data-delete-url="${escapeHtml(deleteEndpointTemplate.replace('999999999', String(ss.id)))}"
                                    title="Hapus screenshot ini"
                                    aria-label="Hapus screenshot ${safeFilename}"
                                >
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="3 6 5 6 21 6"/>
                                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                        <path d="M10 11v6"/>
                                        <path d="M14 11v6"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                `;

                const previewImg = card.querySelector('img');
                if (previewImg) {
                    previewImg.addEventListener('error', () => {
                        previewImg.src = fallbackPreviewDataUri;
                    }, { once: true });
                }

                const previewBtn = card.querySelector('[data-preview-trigger]');
                previewBtn?.addEventListener('click', () => openLightbox(card, previewBtn));
                card.querySelector('.copy-url-btn')?.addEventListener('click', async (e) => {
                    e.stopPropagation();
                    if (imgUrl) {
                        try {
                            await navigator.clipboard.writeText(imgUrl);
                            notify('URL gambar disalin');
                        } catch {
                            notify('Gagal menyalin URL');
                        }
                    }
                });
                card.querySelector('.delete-ss-btn')?.addEventListener('click', (e) => {
                    e.stopPropagation();
                    handleDeleteScreenshot(card.querySelector('.delete-ss-btn'));
                });

                grid.prepend(card);
                cards.unshift(card);

                if (countBadge) {
                    const currentCount = parseInt(countBadge.textContent, 10) || 0;
                    countBadge.textContent = `${currentCount + 1} ss`;
                }

                if (ss.device_name) {
                    const devEl = document.getElementById('detail-device-name');
                    if (devEl) {
                        devEl.textContent = ss.device_name;
                        devEl.title = ss.device_name;
                        devEl.classList.add('text-[#146C43]');
                        setTimeout(() => devEl.classList.remove('text-[#146C43]'), 1400);
                    }
                }
                if (ss.resolution) {
                    const resEl = document.getElementById('detail-resolution');
                    if (resEl) {
                        resEl.textContent = ss.resolution;
                        resEl.title = ss.resolution;
                        resEl.classList.add('text-[#146C43]');
                        setTimeout(() => resEl.classList.remove('text-[#146C43]'), 1400);
                    }
                }
                if (ss.status) {
                    const stEl = document.getElementById('detail-ss-status');
                    if (stEl) {
                        stEl.textContent = ss.status;
                    }
                    const dotEl = document.getElementById('detail-ss-status-dot');
                    if (dotEl) {
                        dotEl.className = `w-2 h-2 rounded-full shrink-0 ${statusDot}`;
                    }
                }

                if (emptyState) emptyState.classList.add('hidden');
                notify(`Capture baru: ${activeWin}`);
            };

            if (window.supabase) {
                const channelName = `hasil_ss_channel_${currentFolder.replace(/[^a-zA-Z0-9_]/g, '_')}`;
                let channelBuilder = window.supabase.channel(channelName);

                if (currentFolder && currentFolder !== 'all' && currentFolder !== 'hasil_ss') {
                    channelBuilder = channelBuilder.on('postgres_changes', {
                        event: 'INSERT',
                        schema: 'public',
                        table: 'hasil_ss',
                        filter: `user_name=eq.${currentFolder}`,
                    }, (payload) => {
                        insertNewCard(payload.new);
                    });
                } else {
                    channelBuilder = channelBuilder.on('postgres_changes', {
                        event: 'INSERT',
                        schema: 'public',
                        table: 'hasil_ss',
                    }, (payload) => {
                        insertNewCard(payload.new);
                    });
                }

                channelBuilder.subscribe();

                setInterval(async () => {
                    try {
                        const topCard = grid.querySelector('.screenshot-card');
                        const maxId = topCard ? Number(topCard.dataset.id || 0) : 0;

                        let query = window.supabase
                            .from('hasil_ss')
                            .select('*')
                            .gt('id', maxId)
                            .order('id', { ascending: true });

                        if (currentFolder && currentFolder !== 'all' && currentFolder !== 'hasil_ss') {
                            query = query.eq('user_name', currentFolder);
                        }

                        const { data, error } = await query;
                        if (!error && Array.isArray(data) && data.length > 0) {
                            data.forEach((item) => insertNewCard(item));
                        }
                    } catch (_) {
                        // silent fallback
                    }
                }, 3500);
            }
        });
    </script>
@endpush
