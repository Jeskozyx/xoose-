@extends('layouts.app')

@section('title', 'Command History - Xoose Remote Service Manager')

@php
    $activeMenu = 'remote.commands';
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
                    <span class="font-semibold text-[#11161C] truncate">Command History</span>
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
        data-live-channel="remote.commands"
    >
        <div class="max-w-[1360px] mx-auto px-5 sm:px-8 py-7 space-y-6">

            {{-- Page Header --}}
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="text-[24px] sm:text-[28px] font-bold tracking-[-0.025em] text-[#11161C] leading-tight">
                        Command Center & History
                    </h1>
                    <p class="text-[14px] text-[#46505C] mt-1.5 max-w-3xl leading-relaxed">
                        Pantau antrean command (<code class="font-mono text-[12px] bg-[#F2F5F8] text-[#11161C] border border-[#E2E7EE] px-1.5 py-0.5 rounded-md">pending</code> &rarr; <code class="font-mono text-[12px] bg-[#F2F5F8] text-[#11161C] border border-[#E2E7EE] px-1.5 py-0.5 rounded-md">delivered</code> &rarr; <code class="font-mono text-[12px] bg-[#F2F5F8] text-[#11161C] border border-[#E2E7EE] px-1.5 py-0.5 rounded-md">acknowledged</code> &rarr; <code class="font-mono text-[12px] bg-[#F2F5F8] text-[#11161C] border border-[#E2E7EE] px-1.5 py-0.5 rounded-md">succeeded</code>/<code class="font-mono text-[12px] bg-[#F2F5F8] text-[#11161C] border border-[#E2E7EE] px-1.5 py-0.5 rounded-md">failed</code>/<code class="font-mono text-[12px] bg-[#F2F5F8] text-[#11161C] border border-[#E2E7EE] px-1.5 py-0.5 rounded-md">expired</code>), batalkan, atau kirim ulang.
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('remote.commands.clear') }}"
                    data-confirm="Bersihkan seluruh riwayat remote command pada semua perangkat Anda? Aplikasi dan perangkat tidak akan dihapus."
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
                        <span>Bersihkan Riwayat</span>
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
                action="{{ route('remote.commands.index') }}"
                class="p-4 sm:p-5 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end"
            >
                <div class="lg:col-span-3">
                    <label for="cmd-filter-status" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">Status</label>
                    <select
                        id="cmd-filter-status"
                        name="status"
                        class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] transition-colors"
                    >
                        <option value="">Semua Status</option>
                        @foreach (['pending', 'delivered', 'acknowledged', 'succeeded', 'failed', 'expired', 'cancelled'] as $st)
                            <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-4">
                    <label for="cmd-filter-device" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">Perangkat</label>
                    <select
                        id="cmd-filter-device"
                        name="device_id"
                        class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] transition-colors"
                    >
                        <option value="">Semua Perangkat</option>
                        @foreach ($devices as $dev)
                            <option value="{{ $dev->id }}" @selected((string)$filters['device_id'] === (string)$dev->id)>{{ $dev->hostname }} ({{ $dev->device_code }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="cmd-filter-service" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">Service Key</label>
                    <input
                        id="cmd-filter-service"
                        type="text"
                        name="service_key"
                        value="{{ $filters['service_key'] }}"
                        placeholder="Filter service_key..."
                        class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] font-mono transition-colors"
                    >
                </div>

                <div class="lg:col-span-2 flex items-center gap-2">
                    <button
                        type="submit"
                        class="flex-1 inline-flex items-center justify-center min-h-[44px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13.5px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                    >
                        Filter
                    </button>
                    @if ($filters['status'] || $filters['device_id'] || $filters['service_key'])
                        <a
                            href="{{ route('remote.commands.index') }}"
                            class="inline-flex items-center justify-center min-h-[44px] px-3.5 rounded-xl bg-white border border-[#7C8794] text-[#11161C] hover:bg-[#F6F8FA] text-[13px] font-semibold transition-colors"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            {{-- Tabel Command --}}
            <div data-live-region="remote-commands-table" class="space-y-6">
                <section class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-[#EDF1F5] text-[11.5px] uppercase tracking-[0.04em] text-[#46505C] bg-[#F6F8FA]">
                                    <th class="px-5 py-3.5 font-semibold">Command &amp; Target</th>
                                    <th class="px-5 py-3.5 font-semibold">Service &amp; Aksi</th>
                                    <th class="px-5 py-3.5 font-semibold">Status</th>
                                    <th class="px-5 py-3.5 font-semibold">TTL / Waktu</th>
                                    <th class="px-5 py-3.5 font-semibold">Hasil Eksekusi</th>
                                    <th class="px-5 py-3.5 font-semibold text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#EDF1F5] text-[13px]">
                                @forelse ($commands as $cmd)
                                    @php
                                        $actionBadgeStyle = match (strtolower((string) $cmd->action)) {
                                            'start', 'resume' => 'bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]',
                                            'stop' => 'bg-[#FFF1F4] text-[#B5143E] border-[#F2B6C6]',
                                            'pause', 'restart' => 'bg-[#FEF7E6] text-[#8A4B08] border-[#E7C87E]',
                                            default => 'bg-[#F2F5F8] text-[#11161C] border-[#E2E7EE]',
                                        };
                                    @endphp
                                    <tr data-live-item="cmd-{{ $cmd->id }}" class="hover:bg-[#F8FAFC] transition-colors">
                                        <td class="px-5 py-3.5">
                                            <div class="font-bold text-[#11161C]">{{ $cmd->device?->hostname ?? 'Unknown Device' }}</div>
                                            <div class="font-mono text-[11.5px] text-[#525D6B] mt-0.5">{{ $cmd->command_id }}</div>
                                        </td>
                                        <td class="px-5 py-3.5">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md border font-mono font-semibold uppercase text-[11px] {{ $actionBadgeStyle }}">
                                                {{ $cmd->action }}
                                            </span>
                                            <div class="mt-1.5">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#F2F5F8] border border-[#E2E7EE] font-mono text-[11.5px] text-[#11161C]">
                                                    {{ $cmd->service_key }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            <x-remote-status-badge :status="$cmd->status" />
                                        </td>
                                        <td class="px-5 py-3.5 text-[12px] text-[#525D6B] whitespace-nowrap font-mono">
                                            <div>Dibuat: {{ $cmd->created_at?->format('H:i:s d/m') }}</div>
                                            <div class="mt-0.5">Expired: {{ $cmd->expires_at?->format('H:i:s d/m') }}</div>
                                        </td>
                                        <td class="px-5 py-3.5 max-w-xs text-[13px] text-[#46505C] leading-relaxed">
                                            {{ $cmd->result_message ?: 'Menunggu konfirmasi Agent...' }}
                                        </td>
                                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-2">
                                                @if (! $cmd->isTerminal())
                                                    <form method="POST" action="{{ route('remote.commands.cancel', $cmd) }}">
                                                        @csrf
                                                        <button
                                                            type="submit"
                                                            class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[34px] px-3 rounded-lg bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] text-[12px] font-semibold hover:bg-[#FFE4EB] transition-colors"
                                                        >
                                                            Cancel
                                                        </button>
                                                    </form>
                                                @elseif ($cmd->device && ! $cmd->device->isRevoked())
                                                    <form method="POST" action="{{ route('remote.commands.retry', $cmd) }}">
                                                        @csrf
                                                        <button
                                                            type="submit"
                                                            class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[34px] px-3 rounded-lg bg-white border border-[#7C8794] text-[#11161C] text-[12px] font-semibold hover:bg-[#F6F8FA] transition-colors"
                                                        >
                                                            Retry
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-5 py-12 text-center">
                                            <p class="text-[14px] font-semibold text-[#11161C]">Belum ada riwayat remote command.</p>
                                            <p class="text-[13px] text-[#525D6B] mt-1">
                                                Perintah yang dikirim dari Device Manager, Service Manager, atau Service Configuration akan tercatat di sini.
                                            </p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                @if ($commands->hasPages())
                    <div>
                        {{ $commands->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
