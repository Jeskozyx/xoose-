@extends('layouts.app')

@section('title', "Service Manager ({$device->hostname}) - Xoose")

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
                    <a href="{{ route('remote.devices.index') }}" class="hidden sm:inline hover:text-[#146C43] transition-colors shrink-0">Device Manager</a>
                    <span class="hidden sm:inline text-[#7C8794] shrink-0" aria-hidden="true">/</span>
                    <a href="{{ route('remote.devices.show', $device) }}" class="hover:text-[#146C43] transition-colors truncate max-w-[140px] sm:max-w-none">{{ $device->hostname }}</a>
                    <span class="text-[#7C8794] shrink-0" aria-hidden="true">/</span>
                    <span class="text-[#11161C] font-semibold shrink-0">Service Manager</span>
                </nav>
            </div>

            <x-live-sync-badge :compact="true" class="shrink-0" />
        </div>
    </header>

    {{-- Scrollable Emerald Studio Canvas --}}
    <div
        class="flex-1 overflow-y-auto bg-[#F5F7F9]"
        data-live-sync
        data-live-endpoint="{{ route('remote.live-sync.revision') }}"
        data-live-channel="remote.services"
        data-live-params="{{ json_encode(['device_id' => $device->id]) }}"
    >
        <div class="max-w-[1360px] mx-auto px-5 sm:px-8 py-7 space-y-6">

            {{-- Page Header --}}
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-6 border-b border-[#E2E7EE]">
                <div class="min-w-0">
                    <p class="text-[12.5px] font-semibold text-[#146C43]">{{ $device->hostname }}</p>
                    <div class="flex flex-wrap items-center gap-3 mt-0.5">
                        <h1 class="text-[24px] sm:text-[28px] font-bold tracking-[-0.025em] text-[#11161C] leading-tight">
                            Service Manager
                        </h1>
                        <span data-live-region="remote-services-device-status" class="inline-flex items-center">
                            <x-remote-status-badge :status="$device->status" />
                        </span>
                    </div>
                    <p class="text-[13.5px] text-[#46505C] mt-1 max-w-2xl leading-relaxed">
                        Kendali lifecycle independen tiap service modular berbasis allowlist ketat (tanpa shell arbitrer).
                    </p>
                </div>

                <a
                    href="{{ route('remote.devices.show', $device) }}"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[40px] px-4 rounded-xl bg-white border border-[#7C8794] text-[13px] font-semibold text-[#11161C] hover:bg-[#F6F8FA] active:bg-[#E8EDF2] transition-colors self-start md:self-end shrink-0"
                >
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M15 18l-6-6 6-6"/>
                    </svg>
                    <span>Kembali ke Detail Perangkat</span>
                </a>
            </div>

            {{-- Flash & Revoked Alerts --}}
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

            {{-- Kartu Kontrol Tiap Service --}}
            <section class="space-y-4" aria-label="Daftar layanan modular perangkat" data-live-region="remote-services-grid">
                @if ($device->isRevoked())
                    <div role="alert" class="rounded-2xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] p-4 sm:px-5 text-[13.5px] flex items-start gap-2.5">
                        <svg class="w-5 h-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                        </svg>
                        <span class="font-semibold leading-relaxed">Perangkat ini telah dicabut (Revoked). Pengiriman perintah remote dinonaktifkan.</span>
                    </div>
                @endif

                @foreach ($definitions as $def)
                    @php
                        $st = $statusMap->get($def->service_key);
                        $currStatus = $st?->current_status ?? 'Unknown';
                    @endphp
                    <article data-live-item="service-{{ $def->service_key }}" class="p-5 sm:p-6 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                        <div class="min-w-0 max-w-2xl">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h2 class="text-[16px] font-bold text-[#11161C]">{{ $def->display_name }}</h2>
                                <span class="px-2.5 py-0.5 rounded-md bg-[#F2F5F8] border border-[#E2E7EE] font-mono text-[12px] text-[#46505C]">{{ $def->service_key }}</span>
                                <x-remote-status-badge :status="$currStatus" />
                            </div>
                            <p class="text-[13px] text-[#46505C] mt-1.5 leading-relaxed">{{ $def->description }}</p>
                            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[12px] text-[#525D6B]">
                                <span>
                                    Config Aktif:
                                    <strong class="font-semibold text-[#11161C] font-mono">v{{ $st?->active_config_version ?? 0 }}</strong>
                                </span>
                                <span>
                                    Dilaporkan: {{ $st?->reported_at ? $st->reported_at->diffForHumans() : 'Belum ada laporan' }}
                                </span>
                                @if (! empty($def->permission_requirements))
                                    <span class="break-words">
                                        Izin: <span class="font-mono text-[#46505C]">{{ implode(', ', $def->permission_requirements) }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @foreach ($def->supported_actions ?? [] as $action)
                                @php
                                    $btnClass = match ($action) {
                                        'start', 'resume' => 'bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white border-[#146C43] shadow-[0_2px_6px_-2px_rgba(20,108,67,0.3)]',
                                        'pause' => 'bg-[#FEF7E6] hover:bg-[#FDF0CC] active:bg-[#FCE7B2] text-[#8A4B08] border-[#E7C87E]',
                                        'stop' => 'bg-[#FFF1F4] hover:bg-[#FFE4EB] active:bg-[#FFD6E1] text-[#B5143E] border-[#F2B6C6]',
                                        default => 'bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] text-[#11161C] border-[#7C8794]',
                                    };
                                @endphp
                                <form method="POST" action="{{ route('remote.services.command', ['device' => $device, 'service' => $def->service_key]) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="{{ $action }}">
                                    <button
                                        type="submit"
                                        @disabled($device->isRevoked())
                                        class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[38px] px-3.5 rounded-xl border text-[12.5px] font-semibold capitalize transition-colors disabled:opacity-45 disabled:cursor-not-allowed {{ $btnClass }}"
                                    >
                                        {{ $action }}
                                    </button>
                                </form>
                            @endforeach

                            <a
                                href="{{ route('remote.configs.edit', ['scope' => 'device-' . $device->id, 'service' => $def->service_key]) }}"
                                class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[38px] px-3.5 rounded-xl bg-[#ECF7F1] border border-[#A7D9BF] text-[12.5px] font-semibold text-[#0D5636] hover:bg-[#DFF2E8] transition-colors"
                            >
                                Config
                            </a>
                        </div>
                    </article>
                @endforeach
            </section>

            {{-- Riwayat Command Terbaru Perangkat --}}
            <section class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden" aria-labelledby="service-recent-commands-heading" data-live-region="remote-services-commands">
                <div class="px-5 py-3.5 border-b border-[#EDF1F5] flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <h2 id="service-recent-commands-heading" class="text-[15px] font-bold text-[#11161C]">Command Terbaru Perangkat</h2>
                        <span class="inline-flex items-center justify-center min-w-[24px] h-[22px] px-2 rounded-md bg-[#E8EDF2] text-[#11161C] text-[11.5px] font-semibold tabular-nums">
                            {{ $device->commands->count() }}
                        </span>
                    </div>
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
                        <div data-live-item="cmd-{{ $cmd->id }}" class="p-3.5 rounded-xl bg-[#F6F8FA] border border-[#E2E7EE] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-[13px] font-bold text-[#11161C] flex flex-wrap items-center gap-1.5">
                                    <span class="capitalize">{{ $cmd->action }}</span>
                                    <span class="text-[#7C8794]" aria-hidden="true">·</span>
                                    <span class="font-mono font-medium text-[#46505C]">{{ $cmd->service_key }}</span>
                                    @if ($cmd->created_at)
                                        <span class="text-[#7C8794]" aria-hidden="true">·</span>
                                        <span class="font-mono text-[11.5px] font-normal text-[#525D6B] tabular-nums">{{ $cmd->created_at->format('H:i:s d/m') }}</span>
                                    @endif
                                </div>
                                <div class="text-[12px] text-[#525D6B] truncate mt-0.5">{{ $cmd->result_message ?? $cmd->command_id }}</div>
                            </div>
                            <x-remote-status-badge :status="$cmd->status" class="shrink-0 self-start sm:self-center" />
                        </div>
                    @empty
                        <div class="py-6 text-center text-[13px] text-[#525D6B]">
                            Belum ada perintah dikirim ke perangkat ini.
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
