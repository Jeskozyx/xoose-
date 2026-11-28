@extends('layouts.app')

@section('title', "Detail {$device->hostname} - Xoose Remote Service Manager")

@php
    $activeMenu = 'remote.devices';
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
                    <a href="{{ route('remote.devices.index') }}" class="hover:text-[#146C43] transition-colors shrink-0">Device Manager</a>
                    <span class="text-[#7C8794] shrink-0" aria-hidden="true">/</span>
                    <span class="text-[#11161C] font-semibold font-mono truncate">{{ $device->device_code }}</span>
                </nav>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <x-live-sync-badge :compact="true" class="shrink-0" />

                <a
                    href="{{ route('remote.devices.index') }}"
                    class="hidden sm:inline-flex items-center gap-1.5 min-h-[38px] px-3 rounded-xl text-[13px] font-semibold text-[#46505C] hover:text-[#146C43] hover:bg-[#ECF7F1] transition-colors shrink-0"
                >
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M15 18l-6-6 6-6"/>
                    </svg>
                    <span>Daftar Perangkat</span>
                </a>
            </div>
        </div>
    </header>

    {{-- Scrollable Emerald Studio Canvas --}}
    <div
        class="flex-1 overflow-y-auto bg-[#F5F7F9]"
        data-live-sync
        data-live-endpoint="{{ route('remote.live-sync.revision') }}"
        data-live-channel="remote.device.show"
        data-live-params="{{ json_encode(['device_id' => $device->id]) }}"
    >
        <div class="max-w-[1360px] mx-auto px-5 sm:px-8 py-7 space-y-6">

            {{-- Device Header & Actions --}}
            <div data-live-region="remote-device-header" class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-6 border-b border-[#E2E7EE]">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-[24px] sm:text-[28px] font-bold tracking-[-0.025em] text-[#11161C] leading-tight break-words">
                            {{ $device->hostname }}
                        </h1>
                        <x-remote-status-badge :status="$device->status" />
                    </div>
                    <p class="text-[12.5px] font-mono text-[#525D6B] mt-2 break-all leading-relaxed">
                        UUID: {{ $device->device_uuid }} · App: {{ $device->managedApp?->name ?? '-' }} (v{{ $device->app_version }}) · OS: {{ $device->os_info ?? 'Windows' }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a
                        href="{{ route('remote.services.index', $device) }}"
                        class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[40px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                    >
                        Buka Service Manager
                    </a>
                    <a
                        href="{{ route('remote.configs.edit', ['scope' => 'device-' . $device->id, 'service' => 'screenshot_service']) }}"
                        class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[40px] px-4 rounded-xl bg-white border border-[#7C8794] text-[#11161C] text-[13px] font-semibold hover:bg-[#F6F8FA] active:bg-[#E8EDF2] transition-colors"
                    >
                        Config Override Perangkat
                    </a>
                    @if (! $device->isRevoked())
                        <form
                            method="POST"
                            action="{{ route('remote.devices.revoke', $device) }}"
                            data-confirm="Cabut akses perangkat {{ $device->hostname }} secara permanen?"
                            onsubmit="return confirm(this.dataset.confirm);"
                            class="inline-flex"
                        >
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[40px] px-4 rounded-xl bg-[#FEF7E6] border border-[#E7C87E] text-[#8A4B08] text-[13px] font-semibold hover:bg-[#FDF0CC] active:bg-[#FCE7B2] transition-colors"
                            >
                                Cabut Akses (Revoke)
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
                            class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[40px] px-4 rounded-xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] text-[13px] font-semibold hover:bg-[#FFE4EB] active:bg-[#FFD6E1] transition-colors"
                        >
                            Hapus Perangkat
                        </button>
                    </form>
                </div>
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

            {{-- Metadata Ringkas & Status Revoked --}}
            <section aria-label="Metadata perangkat" data-live-region="remote-device-kpis" class="space-y-4">
                @if ($device->isRevoked())
                    <div role="alert" class="rounded-2xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] p-4 sm:px-5 text-[13.5px] flex items-start gap-2.5">
                        <svg class="w-5 h-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                        </svg>
                        <span class="font-semibold leading-relaxed">Perangkat ini berstatus Revoked. Token otorisasi tidak lagi aktif dan pengiriman perintah cepat dinonaktifkan.</span>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="rounded-2xl border border-[#E2E7EE] bg-white p-5 shadow-[0_1px_2px_rgba(17,22,28,0.03)]">
                        <div class="text-[12.5px] font-semibold text-[#525D6B]">Versi Aplikasi</div>
                        <div class="mt-2 text-[22px] font-bold font-mono text-[#11161C] tabular-nums leading-none">v{{ $device->app_version }}</div>
                    </div>
                    <div class="rounded-2xl border border-[#E2E7EE] bg-white p-5 shadow-[0_1px_2px_rgba(17,22,28,0.03)]">
                        <div class="text-[12.5px] font-semibold text-[#525D6B]">Terakhir Terlihat</div>
                        <div class="mt-2 text-[15px] font-bold text-[#11161C] tabular-nums leading-snug">{{ $device->last_seen_at ? $device->last_seen_at->format('d M Y, H:i:s') : 'Belum ada' }}</div>
                    </div>
                    <div class="rounded-2xl border border-[#E2E7EE] bg-white p-5 shadow-[0_1px_2px_rgba(17,22,28,0.03)]">
                        <div class="text-[12.5px] font-semibold text-[#525D6B]">Alamat IP Terakhir</div>
                        <div class="mt-2 text-[15px] font-bold font-mono text-[#11161C] leading-snug">{{ $device->last_ip ?? '-' }}</div>
                    </div>
                    <div class="rounded-2xl border border-[#E2E7EE] bg-white p-5 shadow-[0_1px_2px_rgba(17,22,28,0.03)]">
                        <div class="text-[12.5px] font-semibold text-[#525D6B]">Uptime Agent Terakhir</div>
                        <div class="mt-2 text-[22px] font-bold font-mono text-[#11161C] tabular-nums leading-none">{{ $device->heartbeats->first() ? number_format($device->heartbeats->first()->agent_uptime, 0) . 's' : '-' }}</div>
                    </div>
                </div>
            </section>

            {{-- Status & Kontrol Cepat Seluruh Service --}}
            <section class="space-y-4" aria-labelledby="modular-services-heading" data-live-region="remote-device-services">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="modular-services-heading" class="text-[17px] font-bold text-[#11161C] tracking-[-0.015em]">
                        Status Layanan Modular ({{ $definitions->count() }} Services)
                    </h2>
                    <a
                        href="{{ route('remote.services.index', $device) }}"
                        class="inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[36px] px-3 rounded-xl text-[13px] font-semibold text-[#146C43] hover:bg-[#ECF7F1] transition-colors"
                    >
                        <span>Kelola Detail</span>
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 18l6-6-6-6"/>
                        </svg>
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach ($definitions as $def)
                        @php
                            $st = $statusMap->get($def->service_key);
                            $currStatus = $st?->current_status ?? 'Unknown';
                            $cfgVer = $st?->active_config_version ?? 0;
                        @endphp
                        <div data-live-item="svc-{{ $def->service_key }}" class="p-5 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] flex flex-col justify-between gap-4">
                            <div>
                                <div class="flex items-start justify-between gap-2.5">
                                    <div class="min-w-0">
                                        <h3 class="text-[15px] font-bold text-[#11161C]">{{ $def->display_name }}</h3>
                                        <div class="mt-1 inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-[#F2F5F8] border border-[#E2E7EE] text-[11.5px] font-mono text-[#46505C]">
                                            <span>{{ $def->service_key }}</span>
                                            <span class="text-[#7C8794]" aria-hidden="true">·</span>
                                            <span>cfg v{{ $cfgVer }}</span>
                                        </div>
                                    </div>
                                    <x-remote-status-badge :status="$currStatus" class="shrink-0" />
                                </div>
                                <p class="text-[13px] text-[#46505C] mt-2.5 leading-relaxed">{{ $def->description }}</p>
                            </div>

                            @if (! $device->isRevoked())
                                <div class="pt-3.5 border-t border-[#EDF1F5] flex flex-wrap gap-2">
                                    @foreach ($def->supported_actions ?? [] as $act)
                                        @php
                                            $quickBtnClass = match ($act) {
                                                'start', 'resume' => 'bg-[#ECF7F1] border-[#A7D9BF] text-[#0D5636] hover:bg-[#146C43] hover:text-white hover:border-[#146C43]',
                                                'pause' => 'bg-[#FEF7E6] border-[#E7C87E] text-[#8A4B08] hover:bg-[#FDF0CC]',
                                                'stop' => 'bg-[#FFF1F4] border-[#F2B6C6] text-[#B5143E] hover:bg-[#FFE4EB]',
                                                default => 'bg-white border-[#7C8794] text-[#11161C] hover:bg-[#F6F8FA]',
                                            };
                                        @endphp
                                        <form method="POST" action="{{ route('remote.services.command', ['device' => $device, 'service' => $def->service_key]) }}">
                                            @csrf
                                            <input type="hidden" name="action" value="{{ $act }}">
                                            <button
                                                type="submit"
                                                class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[34px] px-3 rounded-xl border text-[12px] font-semibold capitalize transition-colors {{ $quickBtnClass }}"
                                            >
                                                {{ $act }}
                                            </button>
                                        </form>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Heartbeats & Command Terbaru --}}
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">
                <section class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden" aria-labelledby="heartbeats-heading" data-live-region="remote-device-heartbeats">
                    <div class="px-5 py-3.5 border-b border-[#EDF1F5] flex items-center justify-between gap-2">
                        <h3 id="heartbeats-heading" class="text-[15px] font-bold text-[#11161C]">Riwayat Heartbeat Terbaru</h3>
                        <span class="inline-flex items-center justify-center min-w-[24px] h-[22px] px-2 rounded-md bg-[#E8EDF2] text-[#11161C] text-[11.5px] font-semibold tabular-nums">
                            {{ $device->heartbeats->count() }}
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-[13px] text-left border-collapse">
                            <thead>
                                <tr class="border-b border-[#EDF1F5] bg-[#F6F8FA] text-[12px] font-semibold text-[#46505C]">
                                    <th scope="col" class="px-5 py-3 whitespace-nowrap">Waktu</th>
                                    <th scope="col" class="px-5 py-3 whitespace-nowrap">Versi</th>
                                    <th scope="col" class="px-5 py-3 whitespace-nowrap">Uptime</th>
                                    <th scope="col" class="px-5 py-3 whitespace-nowrap">IP</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#EDF1F5]">
                                @forelse ($device->heartbeats as $hb)
                                    <tr data-live-item="hb-{{ $hb->id }}" class="hover:bg-[#F8FAFC] transition-colors">
                                        <td class="px-5 py-3 text-[#11161C] tabular-nums whitespace-nowrap">{{ $hb->received_at?->format('H:i:s d/m') }}</td>
                                        <td class="px-5 py-3 font-mono text-[#1E4E79] font-semibold whitespace-nowrap">v{{ $hb->app_version }}</td>
                                        <td class="px-5 py-3 font-mono text-[#11161C] tabular-nums whitespace-nowrap">{{ number_format($hb->agent_uptime, 1) }}s</td>
                                        <td class="px-5 py-3 font-mono text-[#525D6B] whitespace-nowrap">{{ $hb->ip_address }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-5 py-8 text-center text-[13px] text-[#525D6B]">
                                            Belum ada heartbeat terekam dari perangkat ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden" aria-labelledby="recent-commands-heading" data-live-region="remote-device-commands">
                    <div class="px-5 py-3.5 border-b border-[#EDF1F5] flex items-center justify-between gap-2">
                        <h3 id="recent-commands-heading" class="text-[15px] font-bold text-[#11161C]">Command Terbaru</h3>
                        <a
                            href="{{ route('remote.commands.index', ['device_id' => $device->id]) }}"
                            class="inline-flex items-center gap-1 min-h-[44px] sm:min-h-[34px] px-2.5 rounded-lg text-[12.5px] font-semibold text-[#146C43] hover:bg-[#ECF7F1] transition-colors"
                        >
                            <span>Semua</span>
                            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 18l6-6-6-6"/>
                            </svg>
                        </a>
                    </div>
                    <div class="p-4 sm:p-5 space-y-2.5">
                        @forelse ($device->commands as $cmd)
                            <div data-live-item="cmd-{{ $cmd->id }}" class="p-3.5 rounded-xl bg-[#F6F8FA] border border-[#E2E7EE] flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="text-[13px] font-bold text-[#11161C] flex flex-wrap items-center gap-1.5">
                                        <span class="capitalize">{{ $cmd->action }}</span>
                                        <span class="text-[#7C8794]" aria-hidden="true">·</span>
                                        <span class="font-mono font-medium text-[#46505C]">{{ $cmd->service_key }}</span>
                                    </div>
                                    <div class="text-[12px] text-[#525D6B] truncate mt-0.5">{{ $cmd->result_message ?? $cmd->command_id }}</div>
                                </div>
                                <x-remote-status-badge :status="$cmd->status" class="shrink-0" />
                            </div>
                        @empty
                            <div class="py-6 text-center text-[13px] text-[#525D6B]">
                                Belum ada perintah dikirim ke perangkat ini.
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            {{-- Log Perangkat Terbaru --}}
            <section class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden" aria-labelledby="recent-device-logs-heading" data-live-region="remote-device-logs">
                <div class="px-5 py-3.5 border-b border-[#EDF1F5] flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <h3 id="recent-device-logs-heading" class="text-[15px] font-bold text-[#11161C]">Log Perangkat Terbaru</h3>
                        <span class="inline-flex items-center justify-center min-w-[24px] h-[22px] px-2 rounded-md bg-[#E8EDF2] text-[#11161C] text-[11.5px] font-semibold tabular-nums">
                            {{ $device->logs->count() }}
                        </span>
                    </div>
                    <a
                        href="{{ route('remote.logs.index', ['device_id' => $device->id]) }}"
                        class="inline-flex items-center gap-1 min-h-[44px] sm:min-h-[34px] px-2.5 rounded-lg text-[12.5px] font-semibold text-[#146C43] hover:bg-[#ECF7F1] transition-colors"
                    >
                        <span>Semua Log</span>
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 18l6-6-6-6"/>
                        </svg>
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-[13px] text-left border-collapse">
                        <thead>
                            <tr class="border-b border-[#EDF1F5] bg-[#F6F8FA] text-[12px] font-semibold text-[#46505C]">
                                <th scope="col" class="px-5 py-3 whitespace-nowrap">Waktu</th>
                                <th scope="col" class="px-5 py-3 whitespace-nowrap">Level &amp; Event</th>
                                <th scope="col" class="px-5 py-3 whitespace-nowrap">Service</th>
                                <th scope="col" class="px-5 py-3">Pesan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EDF1F5]">
                            @forelse ($device->logs as $log)
                                <tr data-live-item="log-{{ $log->id }}" class="hover:bg-[#F8FAFC] transition-colors align-top">
                                    <td class="px-5 py-3 font-mono text-[12px] text-[#525D6B] tabular-nums whitespace-nowrap">
                                        {{ $log->created_at?->format('H:i:s d/m') }}
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-remote-status-badge :status="strtoupper((string) $log->level)" />
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#F2F5F8] border border-[#E2E7EE] font-mono text-[11px] text-[#46505C]">
                                                {{ $log->event_type }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#F2F5F8] border border-[#E2E7EE] font-mono text-[11.5px] font-semibold text-[#11161C]">
                                            {{ $log->service_key }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-[#11161C] leading-relaxed">
                                        {{ $log->message }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-8 text-center text-[13px] text-[#525D6B]">
                                        Belum ada catatan log terekam dari perangkat ini.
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
