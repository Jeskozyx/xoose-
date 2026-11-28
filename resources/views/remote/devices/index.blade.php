@extends('layouts.app')

@section('title', 'Device Manager - Xoose Remote Service Manager')

@php
    $activeMenu = 'remote.devices';
    $hasActiveFilter = (bool) ($filters['q'] || $filters['status'] || $filters['managed_app_id']);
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
                    <a href="{{ route('remote.apps.index') }}" class="hover:text-[#146C43] transition-colors shrink-0">Remote Manager</a>
                    <span class="text-[#7C8794] shrink-0" aria-hidden="true">/</span>
                    <span class="text-[#11161C] font-semibold truncate">Device Manager</span>
                </nav>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <x-live-sync-badge :compact="true" class="shrink-0" />

                <a
                    href="{{ route('remote.apps.index') }}"
                    class="hidden sm:inline-flex items-center gap-1.5 min-h-[38px] px-3 rounded-xl text-[13px] font-semibold text-[#146C43] hover:bg-[#ECF7F1] transition-colors shrink-0"
                >
                    <span>Application Manager</span>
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
        data-live-channel="remote.devices"
    >
        <div class="max-w-[1360px] mx-auto px-5 sm:px-8 py-7 space-y-6">

            {{-- Page Header --}}
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6 border-b border-[#E2E7EE]">
                <div class="min-w-0">
                    <p class="text-[12.5px] font-semibold text-[#146C43]">Remote Control Plane</p>
                    <h1 class="text-[24px] sm:text-[28px] font-bold tracking-[-0.025em] text-[#11161C] leading-tight mt-0.5">
                        Device Manager
                    </h1>
                    <p class="text-[13.5px] text-[#46505C] mt-1 max-w-2xl leading-relaxed">
                        Pantau seluruh perangkat Windows terdaftar, status Online/Offline real-time, dan cabut akses (revoke) kapan saja.
                    </p>
                </div>

                <a
                    href="{{ route('remote.apps.index') }}"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[40px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors self-start sm:self-end shrink-0"
                >
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                    <span>Buat Kode Enrollment</span>
                </a>
            </div>

            {{-- Flash Messages --}}
            @if (session('success'))
                <div role="status" class="rounded-2xl bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] p-4 sm:px-5 text-[13.5px] flex items-start gap-2.5">
                    <svg class="w-5 h-5 text-[#146C43] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <span class="font-medium leading-relaxed">{{ session('success') }}</span>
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

            {{-- Ringkasan Status (Spotlight on KPI #1 ONLY) --}}
            <section aria-label="Ringkasan status perangkat" data-live-region="remote-devices-kpis">
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    {{-- KPI #1: Spotlight Emerald Card --}}
                    <div class="rounded-2xl border border-[#0E5636] bg-gradient-to-br from-[#0B4A2E] via-[#136942] to-[#17774B] p-5 text-white shadow-[0_10px_26px_-14px_rgba(14,86,54,0.45)]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-semibold text-[#E4F5EC]">Total Perangkat</span>
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-white text-[#0E5636] shadow-[0_2px_6px_rgba(11,74,46,0.22)]" aria-hidden="true">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="3" width="20" height="14" rx="2.5"/>
                                    <line x1="8" y1="21" x2="16" y2="21"/>
                                    <line x1="12" y1="17" x2="12" y2="21"/>
                                </svg>
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-[28px] font-bold tracking-[-0.025em] text-white tabular-nums leading-none">{{ $stats['total'] }}</span>
                            <span class="text-[12.5px] font-medium text-[#DCF2E6]">unit terdaftar</span>
                        </div>
                        <p class="mt-2.5 text-[12.5px] text-[#E4F5EC]">Seluruh perangkat sesuai filter aktif</p>
                    </div>

                    {{-- KPI #2: Online --}}
                    <div class="rounded-2xl border border-[#E2E7EE] bg-white p-5 shadow-[0_1px_2px_rgba(17,22,28,0.03)]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-semibold text-[#46505C]">Online</span>
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#ECF7F1] text-[#0D5636] border border-[#CBE7D8]" aria-hidden="true">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                    <polyline points="22 4 12 14.01 9 11.01"/>
                                </svg>
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-[28px] font-bold tracking-[-0.025em] text-[#0D5636] tabular-nums leading-none">{{ $stats['online'] }}</span>
                            <span class="text-[12.5px] font-medium text-[#525D6B]">aktif</span>
                        </div>
                        <p class="mt-2.5 text-[12.5px] text-[#525D6B]">Heartbeat terbaru terdeteksi</p>
                    </div>

                    {{-- KPI #3: Offline --}}
                    <div class="rounded-2xl border border-[#E2E7EE] bg-white p-5 shadow-[0_1px_2px_rgba(17,22,28,0.03)]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-semibold text-[#46505C]">Offline</span>
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#F1F4F8] text-[#46505C] border border-[#DCE2EA]" aria-hidden="true">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="8" y1="12" x2="16" y2="12"/>
                                </svg>
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-[28px] font-bold tracking-[-0.025em] text-[#11161C] tabular-nums leading-none">{{ $stats['offline'] }}</span>
                            <span class="text-[12.5px] font-medium text-[#525D6B]">tidak aktif</span>
                        </div>
                        <p class="mt-2.5 text-[12.5px] text-[#525D6B]">Menunggu koneksi agent berikutnya</p>
                    </div>

                    {{-- KPI #4: Revoked --}}
                    <div class="rounded-2xl border border-[#E2E7EE] bg-white p-5 shadow-[0_1px_2px_rgba(17,22,28,0.03)]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-semibold text-[#46505C]">Revoked</span>
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#FFF1F4] text-[#B5143E] border border-[#F2B6C6]" aria-hidden="true">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                                </svg>
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-[28px] font-bold tracking-[-0.025em] text-[#B5143E] tabular-nums leading-none">{{ $stats['revoked'] }}</span>
                            <span class="text-[12.5px] font-medium text-[#525D6B]">dicabut</span>
                        </div>
                        <p class="mt-2.5 text-[12.5px] text-[#525D6B]">Token perangkat dinonaktifkan</p>
                    </div>
                </div>
            </section>

            {{-- Filter Bar --}}
            <section class="rounded-2xl border border-[#E2E7EE] bg-white p-5 shadow-[0_1px_2px_rgba(17,22,28,0.03)]" aria-label="Filter daftar perangkat">
                <form method="GET" action="{{ route('remote.devices.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end">
                    <div class="sm:col-span-2 lg:col-span-5">
                        <label for="device-filter-q" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                            Cari Perangkat
                        </label>
                        <input
                            id="device-filter-q"
                            type="text"
                            name="q"
                            value="{{ $filters['q'] }}"
                            placeholder="Cari hostname, device code, atau UUID..."
                            class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] transition-colors"
                        >
                    </div>

                    <div class="lg:col-span-3">
                        <label for="device-filter-app" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                            Aplikasi
                        </label>
                        <select
                            id="device-filter-app"
                            name="managed_app_id"
                            class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] transition-colors"
                        >
                            <option value="">Semua Aplikasi</option>
                            @foreach ($apps as $app)
                                <option value="{{ $app->id }}" @selected((string) $filters['managed_app_id'] === (string) $app->id)>{{ $app->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="device-filter-status" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                            Status
                        </label>
                        <select
                            id="device-filter-status"
                            name="status"
                            class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] transition-colors"
                        >
                            <option value="">Semua Status</option>
                            @foreach (['Online', 'Offline', 'Pending', 'Revoked'] as $st)
                                <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-2 flex items-center gap-2">
                        <button
                            type="submit"
                            class="flex-1 inline-flex items-center justify-center min-h-[44px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13.5px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                        >
                            Filter
                        </button>
                        @if ($hasActiveFilter)
                            <a
                                href="{{ route('remote.devices.index') }}"
                                class="inline-flex items-center justify-center min-h-[44px] px-3.5 rounded-xl bg-white border border-[#7C8794] text-[13px] font-semibold text-[#11161C] hover:bg-[#F6F8FA] active:bg-[#E8EDF2] transition-colors shrink-0"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </section>

            {{-- Tabel Perangkat --}}
            <section class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden" aria-label="Daftar perangkat terdaftar" data-live-region="remote-devices-table">
                <div class="px-5 sm:px-6 py-3.5 border-b border-[#EDF1F5] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-[15px] font-bold text-[#11161C]">Daftar Perangkat</h2>
                        <span class="inline-flex items-center justify-center min-w-[24px] h-[22px] px-2 rounded-md bg-[#E8EDF2] text-[#11161C] text-[11.5px] font-semibold tabular-nums">
                            {{ $devices->count() }}
                        </span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-[#EDF1F5] bg-[#F6F8FA] text-[12px] font-semibold text-[#46505C]">
                                <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Perangkat</th>
                                <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Aplikasi &amp; Versi</th>
                                <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Status</th>
                                <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Layanan Aktif</th>
                                <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Terakhir Terlihat</th>
                                <th scope="col" class="px-5 py-3.5 whitespace-nowrap text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EDF1F5] text-[13.5px]">
                            @forelse ($devices as $device)
                                <tr data-live-item="device-{{ $device->id }}" class="hover:bg-[#F8FAFC] transition-colors">
                                    <td class="px-5 py-4 align-middle">
                                        <a href="{{ route('remote.devices.show', $device) }}" class="font-bold text-[#11161C] hover:text-[#146C43] transition-colors">
                                            {{ $device->hostname }}
                                        </a>
                                        <div class="text-[12px] font-mono text-[#525D6B] mt-0.5">
                                            {{ $device->device_code }} · {{ $device->os_info ?? 'Windows' }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 align-middle">
                                        <div class="font-semibold text-[#11161C]">{{ $device->managedApp?->name ?? '-' }}</div>
                                        <span class="inline-flex mt-1 px-2 py-0.5 rounded-md bg-[#EEF4FA] text-[#1E4E79] border border-[#D4E3F1] font-mono text-[11.5px] font-semibold">
                                            v{{ $device->app_version }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 align-middle whitespace-nowrap">
                                        <x-remote-status-badge :status="$device->status" />
                                    </td>
                                    <td class="px-5 py-4 align-middle whitespace-nowrap tabular-nums">
                                        @php
                                            $runningCount = $device->serviceStatuses->where('current_status', 'Running')->count();
                                            $totalSvc = $device->serviceStatuses->count();
                                        @endphp
                                        <span class="text-[13px] font-semibold text-[#11161C]">{{ $runningCount }} Running</span>
                                        <span class="text-[12px] text-[#525D6B]">/ {{ $totalSvc }} reported</span>
                                    </td>
                                    <td class="px-5 py-4 align-middle text-[12.5px] text-[#46505C] whitespace-nowrap">
                                        <div>{{ $device->last_seen_at ? $device->last_seen_at->diffForHumans() : 'Belum ada heartbeat' }}</div>
                                        @if ($device->last_ip)
                                            <div class="font-mono text-[11.5px] text-[#525D6B] mt-0.5">{{ $device->last_ip }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 align-middle text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a
                                                href="{{ route('remote.devices.show', $device) }}"
                                                class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[36px] px-3 rounded-xl bg-white border border-[#7C8794] text-[12.5px] font-semibold text-[#11161C] hover:bg-[#F6F8FA] active:bg-[#E8EDF2] transition-colors"
                                            >
                                                Detail
                                            </a>
                                            <a
                                                href="{{ route('remote.services.index', $device) }}"
                                                class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[36px] px-3 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[12.5px] font-semibold transition-colors"
                                            >
                                                Services
                                            </a>
                                            @if (! $device->isRevoked())
                                                <form
                                                    method="POST"
                                                    action="{{ route('remote.devices.revoke', $device) }}"
                                                    data-confirm="Cabut akses perangkat {{ $device->hostname }}? Token perangkat akan langsung tidak berlaku."
                                                    onsubmit="return confirm(this.dataset.confirm);"
                                                    class="inline-flex"
                                                >
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[36px] px-3 rounded-xl bg-[#FEF7E6] border border-[#E7C87E] text-[#8A4B08] text-[12.5px] font-semibold hover:bg-[#FDF0CC] active:bg-[#FCE7B2] transition-colors"
                                                    >
                                                        Revoke
                                                    </button>
                                                </form>
                                            @endif
                                            <form
                                                method="POST"
                                                action="{{ route('remote.devices.destroy', $device) }}"
                                                data-confirm="Hapus permanen perangkat {{ $device->hostname }} ({{ $device->device_code }}) beserta seluruh command, heartbeat, status, dan log-nya?"
                                                onsubmit="return confirm(this.dataset.confirm);"
                                                class="inline-flex"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[36px] px-3 rounded-xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] text-[12.5px] font-semibold hover:bg-[#FFE4EB] active:bg-[#FFD6E1] transition-colors"
                                                >
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center">
                                        @if ($hasActiveFilter)
                                            <p class="text-[15px] font-semibold text-[#11161C]">Tidak ada perangkat yang cocok dengan filter ini.</p>
                                            <p class="text-[13px] text-[#525D6B] mt-1">Coba ubah kata kunci pencarian atau reset filter untuk melihat semua perangkat.</p>
                                            <a
                                                href="{{ route('remote.devices.index') }}"
                                                class="mt-4 inline-flex items-center justify-center min-h-[44px] sm:min-h-[38px] px-4 rounded-xl bg-white border border-[#7C8794] text-[13px] font-semibold text-[#11161C] hover:bg-[#F6F8FA] transition-colors"
                                            >
                                                Reset Filter
                                            </a>
                                        @else
                                            <p class="text-[15px] font-semibold text-[#11161C]">Belum ada perangkat yang terdaftar.</p>
                                            <p class="text-[13px] text-[#525D6B] mt-1">Buat kode enrollment pada Application Manager, lalu hubungkan klien LoveYou dari perangkat Windows target.</p>
                                            <a
                                                href="{{ route('remote.apps.index') }}"
                                                class="mt-4 inline-flex items-center justify-center min-h-[44px] sm:min-h-[38px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] text-white text-[13px] font-semibold transition-colors"
                                            >
                                                Buka Application Manager
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
@endsection
