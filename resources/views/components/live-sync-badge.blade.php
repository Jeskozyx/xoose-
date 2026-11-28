{{--
    ==========================================================================
    Komponen Kontrol & Indikator Xoose Live Sync
    Path: resources/views/components/live-sync-badge.blade.php
    Pemakaian di Blade: <x-live-sync-badge /> atau <x-live-sync-badge :compact="true" label="Live" />
    ==========================================================================
--}}

@props([
    'label' => 'Live',
    'compact' => false,
])

<div
    data-live-sync-badge
    {{ $attributes->merge(['class' => 'inline-flex flex-wrap sm:flex-nowrap items-center gap-1.5 max-w-full']) }}
>
    {{-- Status Indicator Pill --}}
    <div
        data-live-status-pill
        data-live-state="live"
        class="inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[34px] px-2.5 sm:px-3 rounded-xl border border-[#A7D9BF] bg-[#ECF7F1] text-[#0D5636] text-[12px] font-semibold transition-colors shrink-0"
        title="Status sinkronisasi data otomatis"
    >
        <span
            data-live-status-dot
            class="w-2 h-2 rounded-full bg-[#127448] shrink-0"
            aria-hidden="true"
        ></span>
        <span
            data-live-status-label
            data-live-default-label="{{ $label }}"
            class="whitespace-nowrap"
        >{{ $label }}</span>
        <span
            data-live-status-time
            aria-live="polite"
            class="{{ $compact ? 'hidden md:inline' : 'hidden sm:inline' }} font-mono text-[11px] font-medium tabular-nums whitespace-nowrap"
        ></span>
    </div>

    {{-- Pause / Resume Toggle Button --}}
    <button
        type="button"
        data-live-toggle-btn
        aria-pressed="false"
        aria-label="Jeda sinkronisasi langsung"
        title="Jeda pembaruan otomatis"
        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] min-w-[44px] sm:min-h-[34px] sm:min-w-0 px-2.5 sm:px-3 rounded-xl border border-[#7C8794] bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] text-[#11161C] text-[12px] font-semibold transition-colors shrink-0"
    >
        <svg
            data-live-icon-pause
            class="w-3.5 h-3.5 text-[#46505C] shrink-0"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2.2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <rect x="6" y="4" width="4" height="16" rx="1"/>
            <rect x="14" y="4" width="4" height="16" rx="1"/>
        </svg>
        <svg
            data-live-icon-resume
            class="hidden w-3.5 h-3.5 text-[#146C43] shrink-0"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2.2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <polygon points="6 4 20 12 6 20 6 4"/>
        </svg>
        <span data-live-toggle-label class="{{ $compact ? 'hidden sm:inline' : 'inline' }} whitespace-nowrap">Jeda</span>
    </button>

    {{-- Manual Sync Now Button --}}
    <button
        type="button"
        data-live-refresh-btn
        aria-label="Segarkan data sekarang"
        title="Segarkan data sekarang"
        class="inline-flex items-center justify-center min-h-[44px] min-w-[44px] sm:min-h-[34px] sm:min-w-[34px] rounded-xl border border-[#7C8794] bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] text-[#11161C] hover:text-[#146C43] transition-colors shrink-0"
    >
        <svg
            data-live-refresh-icon
            class="w-3.5 h-3.5 shrink-0"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2.1"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <polyline points="23 4 23 10 17 10"/>
            <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
        </svg>
    </button>
</div>
