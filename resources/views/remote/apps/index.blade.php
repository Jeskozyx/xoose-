@extends('layouts.app')

@section('title', 'Application Manager - Xoose Remote Service Manager')

@php
    $activeMenu = 'remote.apps';
@endphp

@section('content')
    {{-- Compact Responsive Top Bar --}}
    <header class="shrink-0 bg-white/95 border-b border-[#E2E7EE] px-4 sm:px-6 lg:px-8 py-2.5 sm:py-3">
        <div class="max-w-[1360px] mx-auto flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex items-center gap-2.5 min-w-0">
                <button
                    type="button"
                    data-sidebar-toggle
                    data-sidebar-reopen
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] lg:min-h-[38px] px-2.5 sm:px-3 rounded-xl border border-[#7C8794] bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] text-[#11161C] text-[13px] font-semibold transition-colors shrink-0"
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

                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-[13px] text-[#525D6B] min-w-0 truncate">
                    <a href="{{ route('dashboard') }}" class="hover:text-[#146C43] transition-colors shrink-0">Xoose</a>
                    <span class="text-[#7C8794] shrink-0" aria-hidden="true">/</span>
                    <span class="hidden sm:inline text-[#46505C] font-medium shrink-0">Remote Manager</span>
                    <span class="hidden sm:inline text-[#7C8794] shrink-0" aria-hidden="true">/</span>
                    <span class="text-[#11161C] font-semibold truncate">Application Manager</span>
                </nav>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <x-live-sync-badge :compact="true" class="shrink-0" />

                <a
                    href="{{ route('remote.devices.index') }}"
                    class="hidden sm:inline-flex items-center gap-1.5 min-h-[38px] px-3 rounded-xl text-[13px] font-semibold text-[#146C43] hover:bg-[#ECF7F1] transition-colors shrink-0"
                >
                    <span>Device Manager</span>
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 18l6-6-6-6"/>
                    </svg>
                </a>
            </div>
        </div>
    </header>

    {{-- Scrollable Emerald Studio Canvas --}}
    <div
        class="flex-1 overflow-y-auto bg-[#F5F7F9]"
        data-live-sync
        data-live-endpoint="{{ route('remote.live-sync.revision') }}"
        data-live-channel="remote.apps"
    >
        <div class="max-w-[1360px] mx-auto px-5 sm:px-8 py-7 space-y-6">

            {{-- Page Header & Primary Controls --}}
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-6 border-b border-[#E2E7EE]">
                <div class="min-w-0">
                    <p class="text-[12.5px] font-semibold text-[#146C43]">Remote Control Plane</p>
                    <h1 class="text-[24px] sm:text-[28px] font-bold tracking-[-0.025em] text-[#11161C] leading-tight mt-0.5">
                        Application Manager
                    </h1>
                    <p class="text-[13.5px] text-[#46505C] mt-1 max-w-2xl leading-relaxed">
                        Kelola aplikasi LoveYou dan modul game, terbitkan kode enrollment perangkat, dan picu build EXE terpusat.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a
                        href="{{ route('remote.devices.index') }}"
                        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[40px] px-4 rounded-xl bg-white border border-[#7C8794] text-[#11161C] text-[13px] font-semibold hover:bg-[#F6F8FA] active:bg-[#E8EDF2] transition-colors"
                    >
                        Lihat Perangkat
                    </a>

                    <a
                        href="{{ route('builder.projects.index') }}"
                        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[40px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                    >
                        Buka App Builder
                    </a>

                    <form
                        method="POST"
                        action="{{ route('remote.reset') }}"
                        data-confirm="Reset Fresh semua data Remote Manager? Semua aplikasi terdaftar, kode enrollment, perangkat, konfigurasi runtime, release, riwayat command, dan seluruh log akan dihapus permanen. Akun Admin & proyek App Builder tetap aman."
                        onsubmit="return confirm(this.dataset.confirm);"
                        class="inline-flex"
                    >
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[40px] px-4 rounded-xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] text-[13px] font-semibold hover:bg-[#FFE4EB] active:bg-[#FFD6E1] transition-colors"
                        >
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="1 4 1 10 7 10"/>
                                <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>
                            </svg>
                            <span>Reset Fresh Semua</span>
                        </button>
                    </form>
                </div>
            </div>

            {{-- Flash Messages --}}
            @if (session('success'))
                <div role="status" class="rounded-2xl bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] p-4 sm:px-5 text-[13.5px] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-2.5 min-w-0">
                        <svg class="w-5 h-5 text-[#146C43] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                        <span class="font-medium leading-relaxed break-words">{{ session('success') }}</span>
                    </div>
                    @if (session('generated_enrollment_code'))
                        <code class="px-3.5 py-2 rounded-xl bg-white border border-[#A7D9BF] font-mono text-[13px] font-bold text-[#0D5636] select-all shrink-0 self-start sm:self-center">
                            {{ session('generated_enrollment_code') }}
                        </code>
                    @endif
                </div>
            @endif

            @if (session('error'))
                <div role="alert" class="rounded-2xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] p-4 sm:px-5 text-[13.5px] flex items-start gap-2.5">
                    <svg class="w-5 h-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="8" x2="12" y2="12"/>
                        <line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <span class="font-medium leading-relaxed">{{ session('error') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-2xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] p-4 sm:px-5 text-[13.5px]">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-5 h-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        <div class="min-w-0">
                            <p class="font-semibold text-[#8F0F32]">Periksa kembali input formulir:</p>
                            <ul class="mt-1 list-disc list-inside space-y-0.5 text-[13px]">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            {{-- KPI Summary Row (Spotlight on KPI #1 ONLY) --}}
            <section aria-label="Ringkasan aplikasi terkelola" data-live-region="remote-apps-kpis">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    {{-- KPI #1: Spotlight Emerald Card --}}
                    <div class="rounded-2xl border border-[#0E5636] bg-gradient-to-br from-[#0B4A2E] via-[#136942] to-[#17774B] p-5 text-white shadow-[0_10px_26px_-14px_rgba(14,86,54,0.45)]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-semibold text-[#E4F5EC]">Total Aplikasi Terkelola</span>
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-white text-[#0E5636] shadow-[0_2px_6px_rgba(11,74,46,0.22)]" aria-hidden="true">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="3" width="7" height="7" rx="1.5"/>
                                    <rect x="14" y="3" width="7" height="7" rx="1.5"/>
                                    <rect x="14" y="14" width="7" height="7" rx="1.5"/>
                                    <rect x="3" y="14" width="7" height="7" rx="1.5"/>
                                </svg>
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-[28px] font-bold tracking-[-0.025em] text-white tabular-nums leading-none">{{ $apps->count() }}</span>
                            <span class="text-[12.5px] font-medium text-[#DCF2E6]">aplikasi terdaftar</span>
                        </div>
                        <p class="mt-2.5 text-[12.5px] text-[#E4F5EC]">Siap menerima enrollment dan konfigurasi runtime</p>
                    </div>

                    {{-- KPI #2: Crisp White Card --}}
                    <div class="rounded-2xl border border-[#E2E7EE] bg-white p-5 shadow-[0_1px_2px_rgba(17,22,28,0.03)]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-semibold text-[#46505C]">Perangkat Online Saat Ini</span>
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#ECF7F1] text-[#0D5636] border border-[#CBE7D8]" aria-hidden="true">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="3" width="20" height="14" rx="2.5"/>
                                    <line x1="8" y1="21" x2="16" y2="21"/>
                                    <line x1="12" y1="17" x2="12" y2="21"/>
                                </svg>
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-[28px] font-bold tracking-[-0.025em] text-[#11161C] tabular-nums leading-none">{{ $apps->sum('online_devices_count') }}</span>
                            <span class="text-[13px] font-medium text-[#525D6B] tabular-nums">/ {{ $apps->sum('devices_count') }} perangkat</span>
                        </div>
                        <p class="mt-2.5 text-[12.5px] text-[#525D6B]">Terhubung aktif melalui heartbeat agent</p>
                    </div>

                    {{-- KPI #3: Crisp White Card --}}
                    <div class="rounded-2xl border border-[#E2E7EE] bg-white p-5 shadow-[0_1px_2px_rgba(17,22,28,0.03)]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-semibold text-[#46505C]">Total Release Terdaftar</span>
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#EEF4FA] text-[#1E4E79] border border-[#D4E3F1]" aria-hidden="true">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                                    <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                                    <line x1="12" y1="22.08" x2="12" y2="12"/>
                                </svg>
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-[28px] font-bold tracking-[-0.025em] text-[#11161C] tabular-nums leading-none">{{ $apps->sum('releases_count') }}</span>
                            <span class="text-[12.5px] font-medium text-[#525D6B]">paket versi</span>
                        </div>
                        <p class="mt-2.5 text-[12.5px] text-[#525D6B]">Tersedia dengan tanda tangan HMAC-SHA256</p>
                    </div>
                </div>
            </section>

            {{-- Form Pendaftaran ManagedApp Baru --}}
            <section class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden" aria-labelledby="register-app-heading">
                <div class="px-5 sm:px-6 py-4 border-b border-[#EDF1F5] bg-[#F6F8FA]">
                    <h2 id="register-app-heading" class="text-[15px] font-bold text-[#11161C]">
                        Daftarkan Aplikasi Baru ke Control Plane
                    </h2>
                    <p class="text-[12.5px] text-[#525D6B] mt-0.5">
                        Tambahkan aplikasi baru untuk mulai membuat kode enrollment, mengelola konfigurasi layanan, dan mengontrol perangkat.
                    </p>
                </div>

                <form method="POST" action="{{ route('remote.apps.store') }}" class="p-5 sm:p-6">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
                        <div class="lg:col-span-3">
                            <label for="app-name" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                                Nama Aplikasi <span class="text-[#B5143E]" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="app-name"
                                type="text"
                                name="name"
                                value="{{ old('name') }}"
                                required
                                placeholder="LoveYou Primary"
                                class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] transition-colors"
                            >
                            @error('name')
                                <p class="mt-1 text-[12px] text-[#B5143E]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <label for="app-slug" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                                Slug <span class="font-normal text-[#525D6B]">(opsional)</span>
                            </label>
                            <input
                                id="app-slug"
                                type="text"
                                name="slug"
                                value="{{ old('slug') }}"
                                placeholder="loveyou"
                                class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] font-mono transition-colors"
                            >
                            @error('slug')
                                <p class="mt-1 text-[12px] text-[#B5143E]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="lg:col-span-3">
                            <label for="app-project-id" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                                Hubungkan Proyek Builder
                            </label>
                            <select
                                id="app-project-id"
                                name="app_project_id"
                                class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] transition-colors"
                            >
                                <option value="">Tanpa tautan proyek</option>
                                @foreach ($availableProjects as $proj)
                                    <option value="{{ $proj->id }}" @selected((string) old('app_project_id') === (string) $proj->id)>
                                        {{ $proj->name }} ({{ $proj->slug }})
                                    </option>
                                @endforeach
                            </select>
                            @error('app_project_id')
                                <p class="mt-1 text-[12px] text-[#B5143E]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <label for="app-current-version" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                                Versi Awal
                            </label>
                            <input
                                id="app-current-version"
                                type="text"
                                name="current_version"
                                value="{{ old('current_version', '1.0.0') }}"
                                placeholder="1.0.0"
                                class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] font-mono transition-colors"
                            >
                            @error('current_version')
                                <p class="mt-1 text-[12px] text-[#B5143E]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-2">
                            <button
                                type="submit"
                                class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13.5px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                            >
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                    <path d="M12 5v14M5 12h14"/>
                                </svg>
                                <span>Daftarkan App</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            {{-- Daftar Managed Apps --}}
            <section class="space-y-4" aria-labelledby="managed-apps-heading" data-live-region="remote-apps-list">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <h2 id="managed-apps-heading" class="text-[16px] font-bold text-[#11161C] tracking-[-0.015em]">
                            Aplikasi Terdaftar
                        </h2>
                        <span class="inline-flex items-center justify-center min-w-[26px] h-[24px] px-2 rounded-lg bg-[#E8EDF2] text-[#11161C] text-[12px] font-semibold tabular-nums">
                            {{ $apps->count() }}
                        </span>
                    </div>
                </div>

                @forelse ($apps as $app)
                    <article data-live-item="app-{{ $app->id }}" class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] hover:border-[#CBD4DF] transition-colors overflow-hidden">
                        <div class="p-5 sm:p-6">
                            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-[17px] font-bold text-[#11161C] tracking-[-0.015em]">{{ $app->name }}</h3>
                                        <span class="px-2.5 py-0.5 rounded-md bg-[#F2F5F8] border border-[#E2E7EE] text-[#11161C] font-mono text-[12px]">{{ $app->slug }}</span>
                                        <span class="px-2.5 py-0.5 rounded-md bg-[#EEF4FA] text-[#1E4E79] border border-[#D4E3F1] font-mono text-[12px] font-semibold">v{{ $app->current_version }}</span>
                                        <x-remote-status-badge :status="$app->build_status" />
                                    </div>

                                    @if ($app->description)
                                        <p class="text-[13px] text-[#46505C] mt-1.5 leading-relaxed">{{ $app->description }}</p>
                                    @endif

                                    <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1.5 text-[12.5px] text-[#525D6B]">
                                        <span class="tabular-nums">
                                            Perangkat:
                                            <strong class="font-semibold text-[#0D5636]">{{ $app->online_devices_count }} Online</strong>
                                            / {{ $app->devices_count }} total
                                        </span>
                                        <span class="tabular-nums">
                                            Release: <strong class="font-semibold text-[#11161C]">{{ $app->releases_count }}</strong>
                                        </span>
                                        @if ($app->project)
                                            <span>
                                                Proyek Builder:
                                                <a href="{{ route('builder.projects.show', $app->project) }}" class="font-semibold text-[#146C43] hover:text-[#0E5636] hover:underline underline-offset-4">
                                                    {{ $app->project->name }}
                                                </a>
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <a
                                        href="{{ route('remote.devices.index', ['managed_app_id' => $app->id]) }}"
                                        class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[38px] px-3.5 rounded-xl bg-white border border-[#7C8794] text-[12.5px] font-semibold text-[#11161C] hover:bg-[#F6F8FA] active:bg-[#E8EDF2] transition-colors tabular-nums"
                                    >
                                        Perangkat ({{ $app->devices_count }})
                                    </a>
                                    <a
                                        href="{{ route('remote.configs.edit', ['scope' => 'app-' . $app->id, 'service' => 'screenshot_service']) }}"
                                        class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[38px] px-3.5 rounded-xl bg-white border border-[#7C8794] text-[12.5px] font-semibold text-[#11161C] hover:bg-[#F6F8FA] active:bg-[#E8EDF2] transition-colors"
                                    >
                                        Konfigurasi Runtime
                                    </a>
                                    <a
                                        href="{{ route('remote.releases.index', ['managed_app_id' => $app->id]) }}"
                                        class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[38px] px-3.5 rounded-xl bg-white border border-[#7C8794] text-[12.5px] font-semibold text-[#11161C] hover:bg-[#F6F8FA] active:bg-[#E8EDF2] transition-colors"
                                    >
                                        Releases
                                    </a>

                                    @if ($app->project)
                                        <form method="POST" action="{{ route('remote.apps.build', $app) }}" class="inline-flex">
                                            @csrf
                                            <input type="hidden" name="format" value="onefile">
                                            <button
                                                type="submit"
                                                class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[38px] px-3.5 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[12.5px] font-semibold shadow-[0_2px_6px_-2px_rgba(20,108,67,0.32)] transition-colors"
                                            >
                                                Build EXE
                                            </button>
                                        </form>
                                    @endif

                                    <form
                                        method="POST"
                                        action="{{ route('remote.apps.destroy', $app) }}"
                                        data-confirm="Hapus aplikasi '{{ $app->name }}' beserta seluruh perangkat, kode enrollment, konfigurasi runtime, release, command, dan log terkait? Proyek App Builder tidak akan ikut terhapus."
                                        onsubmit="return confirm(this.dataset.confirm);"
                                        class="inline-flex"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[38px] px-3.5 rounded-xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] text-[12.5px] font-semibold hover:bg-[#FFE4EB] active:bg-[#FFD6E1] transition-colors"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        {{-- Enrollment Code Generator Panel --}}
                        <div class="px-5 sm:px-6 py-4 bg-[#F6F8FA] border-t border-[#EDF1F5] flex flex-col xl:flex-row xl:items-end justify-between gap-4">
                            <form method="POST" action="{{ route('remote.apps.enrollments.store', $app) }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end w-full xl:max-w-2xl">
                                @csrf
                                <div class="sm:col-span-6">
                                    <label for="enr-label-{{ $app->id }}" class="block text-[12px] font-semibold text-[#46505C] mb-1">
                                        Label Perangkat
                                    </label>
                                    <input
                                        id="enr-label-{{ $app->id }}"
                                        type="text"
                                        name="label"
                                        placeholder="Contoh: Laptop Operasional A"
                                        class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13px] transition-colors"
                                    >
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="enr-max-{{ $app->id }}" class="block text-[12px] font-semibold text-[#46505C] mb-1">
                                        Maks. Pakai
                                    </label>
                                    <input
                                        id="enr-max-{{ $app->id }}"
                                        type="number"
                                        name="max_uses"
                                        value="1"
                                        min="1"
                                        max="500"
                                        title="Maksimal perangkat"
                                        class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13px] tabular-nums transition-colors"
                                    >
                                </div>
                                <div class="sm:col-span-4">
                                    <button
                                        type="submit"
                                        class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13px] font-semibold shadow-[0_2px_6px_-2px_rgba(20,108,67,0.3)] transition-colors"
                                    >
                                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                            <path d="M12 5v14M5 12h14"/>
                                        </svg>
                                        <span>Buat Kode Enrollment</span>
                                    </button>
                                </div>
                            </form>

                            @if ($app->enrollments->isNotEmpty())
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[12px] font-medium text-[#525D6B]">Kode Terbaru:</span>
                                    @foreach ($app->enrollments->take(3) as $enr)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-white border border-[#E2E7EE] font-mono text-[12px] text-[#11161C]">
                                            <span class="select-all font-semibold">{{ $enr->enrollment_code }}</span>
                                            <span class="text-[#525D6B] font-sans text-[11.5px] tabular-nums">({{ $enr->uses_count }}/{{ $enr->max_uses }} · {{ $enr->status }})</span>
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-[#E2E7EE] bg-white p-10 text-center shadow-[0_1px_2px_rgba(17,22,28,0.03)]">
                        <div class="w-12 h-12 mx-auto rounded-2xl bg-[#ECF7F1] text-[#146C43] flex items-center justify-center mb-3.5" aria-hidden="true">
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="7" height="7" rx="1.5"/>
                                <rect x="14" y="3" width="7" height="7" rx="1.5"/>
                                <rect x="14" y="14" width="7" height="7" rx="1.5"/>
                                <rect x="3" y="14" width="7" height="7" rx="1.5"/>
                            </svg>
                        </div>
                        <h3 class="text-[16px] font-bold text-[#11161C]">Belum ada aplikasi di Remote Service Manager</h3>
                        <p class="text-[13.5px] text-[#46505C] mt-1.5 max-w-md mx-auto leading-relaxed">
                            Isi formulir pendaftaran di atas untuk menambahkan aplikasi LoveYou atau modul game pertama Anda ke Control Plane.
                        </p>
                    </div>
                @endforelse
            </section>
        </div>
    </div>
@endsection
