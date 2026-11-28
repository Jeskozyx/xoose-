@extends('layouts.app')

@section('title', 'Logs & Monitoring - Xoose Remote Service Manager')

@php
    $activeMenu = 'remote.logs';
@endphp

@section('content')
    {{-- Top Navigation Bar --}}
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

                <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-[13px] text-[#525D6B] min-w-0 truncate">
                    <a href="{{ route('remote.apps.index') }}" class="font-medium text-[#525D6B] hover:text-[#146C43] transition-colors truncate">
                        Remote Manager
                    </a>
                    <span class="text-[#7C8794]" aria-hidden="true">/</span>
                    <span class="font-semibold text-[#11161C] truncate">Logs &amp; Monitoring</span>
                </nav>
            </div>

            <x-live-sync-badge :compact="true" class="shrink-0" />
        </div>
    </header>

    {{-- Main Scrollable Studio Canvas --}}
    <div
        class="flex-1 overflow-y-auto bg-[#F5F7F9]"
        data-live-sync
        data-live-endpoint="{{ route('remote.live-sync.revision') }}"
        data-live-channel="remote.logs"
    >
        <div class="max-w-[1360px] mx-auto px-5 sm:px-8 py-7 space-y-6">

            {{-- Page Header --}}
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="text-[24px] sm:text-[28px] font-bold tracking-[-0.025em] text-[#11161C] leading-tight">
                        Logs, Errors & Admin Audit Trail
                    </h1>
                    <p class="text-[14px] text-[#46505C] mt-1.5 max-w-3xl leading-relaxed">
                        Audit lengkap seluruh tindakan admin Xoose, event eksekusi command, perubahan konfigurasi, dan log error lokal perangkat.
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('remote.logs.clear') }}"
                    data-confirm="Bersihkan seluruh catatan log & audit trail pada Remote Manager Anda? Aplikasi dan perangkat tetap tersimpan."
                    onsubmit="return confirm(this.dataset.confirm);"
                    class="shrink-0 self-start md:self-auto"
                >
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] text-[13.5px] font-semibold hover:bg-[#FFE4EB] active:bg-[#FFD6E1] transition-colors"
                    >
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="3 6 5 6 21 6"/>
                            <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                            <path d="M10 11v6M14 11v6"/>
                        </svg>
                        <span>Bersihkan Semua Log</span>
                    </button>
                </form>
            </div>

            {{-- Flash Banners --}}
            @if (session('success'))
                <div role="status" class="flex items-start gap-3 p-4 rounded-2xl bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] text-[13.5px]">
                    <svg class="w-5 h-5 shrink-0 mt-0.5 text-[#146C43]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <p class="leading-relaxed font-medium">{{ session('success') }}</p>
                </div>
            @endif

            @if (session('error'))
                <div role="alert" class="flex items-start gap-3 p-4 rounded-2xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] text-[13.5px]">
                    <svg class="w-5 h-5 shrink-0 mt-0.5 text-[#B5143E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="8" x2="12" y2="12"/>
                        <line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <p class="leading-relaxed font-medium">{{ session('error') }}</p>
                </div>
            @endif

            {{-- Filter Bar --}}
            <form
                method="GET"
                action="{{ route('remote.logs.index') }}"
                class="p-4 sm:p-5 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-12 gap-3.5 items-end"
            >
                <div class="sm:col-span-2 xl:col-span-4">
                    <label for="log-filter-q" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">Kata Kunci</label>
                    <input
                        id="log-filter-q"
                        type="text"
                        name="q"
                        value="{{ $filters['q'] }}"
                        placeholder="Cari pesan atau service..."
                        class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] transition-colors"
                    >
                </div>

                <div class="xl:col-span-2">
                    <label for="log-filter-event" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">Tipe Event</label>
                    <select
                        id="log-filter-event"
                        name="event_type"
                        class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13px] transition-colors"
                    >
                        <option value="">Semua Event</option>
                        @foreach (['admin_audit', 'agent_event', 'command_event', 'config_event', 'enrollment_event', 'security_event', 'heartbeat_timeout'] as $et)
                            <option value="{{ $et }}" @selected($filters['event_type'] === $et)>{{ $et }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="xl:col-span-2">
                    <label for="log-filter-level" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">Level</label>
                    <select
                        id="log-filter-level"
                        name="level"
                        class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13px] transition-colors"
                    >
                        <option value="">Semua Level</option>
                        @foreach (['debug', 'info', 'warning', 'error', 'critical'] as $lvl)
                            <option value="{{ $lvl }}" @selected($filters['level'] === $lvl)>{{ strtoupper($lvl) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="xl:col-span-2">
                    <label for="log-filter-device" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">Perangkat</label>
                    <select
                        id="log-filter-device"
                        name="device_id"
                        class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13px] transition-colors"
                    >
                        <option value="">Semua Perangkat</option>
                        @foreach ($devices as $dev)
                            <option value="{{ $dev->id }}" @selected((string)$filters['device_id'] === (string)$dev->id)>{{ $dev->hostname }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2 xl:col-span-2 flex items-center gap-2">
                    <button
                        type="submit"
                        class="flex-1 inline-flex items-center justify-center min-h-[44px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13.5px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                    >
                        Filter
                    </button>
                    @if ($filters['q'] || $filters['level'] || $filters['event_type'] || $filters['device_id'])
                        <a
                            href="{{ route('remote.logs.index') }}"
                            class="inline-flex items-center justify-center min-h-[44px] px-3.5 rounded-xl bg-white border border-[#7C8794] text-[#11161C] hover:bg-[#F6F8FA] text-[13px] font-semibold transition-colors"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            {{-- Tabel Logs --}}
            <div data-live-region="remote-logs-table" class="space-y-6">
                <section class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-[#EDF1F5] text-[11.5px] uppercase tracking-[0.04em] text-[#46505C] bg-[#F6F8FA]">
                                    <th class="px-5 py-3.5 font-semibold">Waktu</th>
                                    <th class="px-5 py-3.5 font-semibold">Level &amp; Event</th>
                                    <th class="px-5 py-3.5 font-semibold">Sumber (Service / Aktor)</th>
                                    <th class="px-5 py-3.5 font-semibold">Pesan &amp; Konteks</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#EDF1F5] text-[13px]">
                                @forelse ($logs as $log)
                                    <tr data-live-item="log-{{ $log->id }}" class="hover:bg-[#F8FAFC] transition-colors align-top">
                                        <td class="px-5 py-3.5 whitespace-nowrap font-mono text-[12px] text-[#525D6B]">
                                            {{ $log->created_at?->format('d/m/Y H:i:s') }}
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            <x-remote-status-badge :status="strtoupper($log->level)" />
                                            <div class="mt-1.5">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#F2F5F8] border border-[#E2E7EE] font-mono text-[11.5px] text-[#11161C]">
                                                    {{ $log->event_type }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#F2F5F8] border border-[#E2E7EE] font-mono text-[12px] font-semibold text-[#11161C]">
                                                {{ $log->service_key }}
                                            </span>
                                            @if ($log->device)
                                                <div class="text-[12px] text-[#46505C] mt-1.5">Device: <strong class="text-[#11161C]">{{ $log->device->hostname }}</strong></div>
                                            @endif
                                            @if ($log->actor)
                                                <div class="text-[12px] text-[#1E4E79] font-medium mt-0.5">Admin: {{ $log->actor->email }}</div>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5">
                                            <div class="text-[#11161C] font-medium leading-relaxed">{{ $log->message }}</div>
                                            @if (! empty($log->context))
                                                <pre class="mt-2 p-2.5 rounded-xl bg-[#F6F8FA] border border-[#E2E7EE] font-mono text-[11px] text-[#46505C] overflow-x-auto max-w-xl leading-relaxed">{{ json_encode($log->context, JSON_UNESCAPED_SLASHES) }}</pre>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-5 py-12 text-center">
                                            <p class="text-[14px] font-semibold text-[#11161C]">Belum ada log atau audit trail yang tercatat.</p>
                                            <p class="text-[13px] text-[#525D6B] mt-1">
                                                Aktivitas admin, perintah remote, pembaruan konfigurasi, dan laporan error perangkat akan tampil di sini.
                                            </p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                @if ($logs->hasPages())
                    <div>
                        {{ $logs->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
