@extends('layouts.app')

@section('title', $project->name . ' - Application Builder')

@php
    $activeMenu = 'builder';
    $statusStyle = match ($project->status) {
        'built' => ['pill' => 'bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]', 'dot' => 'bg-[#127448]', 'label' => 'Built'],
        'building' => ['pill' => 'bg-[#FEF7E6] text-[#8A4B08] border-[#E7C87E]', 'dot' => 'bg-[#8A4B08]', 'label' => 'Building'],
        'ready' => ['pill' => 'bg-[#EEF4FA] text-[#1E4E79] border-[#C8DAEC]', 'dot' => 'bg-[#1E4E79]', 'label' => 'Ready'],
        'failed' => ['pill' => 'bg-[#FFF1F4] text-[#B5143E] border-[#F2B6C6]', 'dot' => 'bg-[#B5143E]', 'label' => 'Failed'],
        default => ['pill' => 'bg-[#F2F5F8] text-[#46505C] border-[#D8E0E9]', 'dot' => 'bg-[#525D6B]', 'label' => ucfirst($project->status ?? 'Draft')],
    };
    $latestBuild = $project->latestBuild;
    $trayNotifActive = !empty($project->features['tray_notifications'] ?? $project->features['notifications'] ?? false);
    $builderQueueName = (string) config('application-builder.queue_name', 'builds');
    $workerCommand = "php artisan queue:work --queue={$builderQueueName},default --tries=1 --timeout=3600";
    $latestIsQueued = $latestBuild && $latestBuild->status === 'queued';
    $latestIsActive = $latestBuild && $latestBuild->isActive();
    $latestDotClass = match (true) {
        $latestIsActive => 'bg-[#8A4B08]',
        $latestBuild && $latestBuild->isSuccessful() => 'bg-[#127448]',
        $latestBuild && $latestBuild->status === 'failed' => 'bg-[#B5143E]',
        default => 'bg-[#7C8794]',
    };
    $latestStatusBadgeClass = match ($latestBuild?->status) {
        'succeeded' => 'bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]',
        'queued', 'preparing', 'building' => 'bg-[#FEF7E6] text-[#8A4B08] border-[#E7C87E]',
        'failed' => 'bg-[#FFF1F4] text-[#B5143E] border-[#F2B6C6]',
        default => 'bg-[#F2F5F8] text-[#46505C] border-[#D8E0E9]',
    };
    $latestCacheBadgeClass = match ($latestBuild?->cache_hit) {
        true => 'bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]',
        false => 'bg-[#F2F5F8] text-[#46505C] border-[#D8E0E9]',
        default => 'bg-transparent text-[#525D6B] border-transparent px-0',
    };
@endphp

@section('content')
    {{-- Top Bar --}}
    <header class="shrink-0 bg-white border-b border-[#E2E7EE] px-4 sm:px-6 lg:px-8 py-3">
        <div class="max-w-[1360px] mx-auto flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <button
                    type="button"
                    data-sidebar-toggle
                    data-sidebar-reopen
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] lg:min-h-[40px] px-2.5 sm:px-3 rounded-xl border border-[#7C8794] bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] text-[#11161C] text-[13px] font-semibold transition-colors shrink-0 cursor-pointer"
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

                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-[13px] text-[#525D6B] min-w-0">
                    <a href="{{ route('dashboard') }}" class="hover:text-[#146C43] transition-colors hidden sm:inline">Xoose</a>
                    <span class="text-[#7C8794] hidden sm:inline" aria-hidden="true">/</span>
                    <a href="{{ route('builder.projects.index') }}" class="hover:text-[#146C43] transition-colors truncate">Application Builder</a>
                    <span class="text-[#7C8794]" aria-hidden="true">/</span>
                    <span class="text-[#11161C] font-semibold font-mono truncate">{{ $project->slug }}</span>
                </nav>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-live-sync-badge :compact="true" class="shrink-0" />

                <a
                    href="{{ route('builder.editor.show', $project) }}"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[40px] px-3.5 rounded-xl bg-white border border-[#7C8794] text-[13px] font-semibold text-[#11161C] hover:bg-[#F6F8FA] active:bg-[#E8EDF2] transition-colors"
                >
                    <svg class="w-4 h-4 text-[#46505C] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                    <span>Edit Source/Template</span>
                </a>
                <a
                    href="{{ route('builder.projects.edit', $project) }}"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[40px] px-3.5 rounded-xl bg-white border border-[#7C8794] text-[13px] font-semibold text-[#11161C] hover:bg-[#F6F8FA] active:bg-[#E8EDF2] transition-colors"
                >
                    <svg class="w-4 h-4 text-[#46505C] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="3"/>
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                    </svg>
                    <span>Ubah Konfigurasi</span>
                </a>
            </div>
        </div>
    </header>

    {{-- Main Workspace --}}
    <div
        class="flex-1 overflow-y-auto bg-[#F5F7F9]"
        data-live-sync
        data-live-endpoint="{{ route('live-sync.revision') }}"
        data-live-channel="builder.show"
        data-live-params='@json(["project_id" => $project->id])'
    >
        <div class="max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-16">
            {{-- Project Summary Header --}}
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3" data-live-region="builder-show-header">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-[24px] sm:text-[28px] font-bold tracking-[-0.025em] text-[#11161C] leading-tight">
                            {{ $project->name }}
                        </h1>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[12px] font-semibold rounded-lg border {{ $statusStyle['pill'] }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $statusStyle['dot'] }}" aria-hidden="true"></span>
                            <span>{{ $statusStyle['label'] }}</span>
                        </span>
                    </div>
                    <p class="text-[12.5px] text-[#525D6B] mt-1.5 font-mono break-all">
                        Workspace: {{ $project->workspace_path }}
                    </p>
                </div>
            </div>

            {{-- Flash Messages --}}
            @if (session('success'))
                <div role="status" class="p-4 rounded-2xl bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] text-[13.5px] font-medium flex items-start gap-3">
                    <svg class="w-5 h-5 text-[#146C43] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div role="alert" class="p-4 rounded-2xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] text-[13.5px] font-medium flex items-start gap-3">
                    <svg class="w-5 h-5 text-[#B5143E] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="8" x2="12" y2="12"/>
                        <line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            {{-- Main Asymmetric Grid (8 + 4) --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- Left Column (8): Build Trigger, Monitor, History --}}
                <div class="lg:col-span-8 space-y-6 min-w-0">
                    {{-- Form Trigger Build --}}
                    <section class="p-5 sm:p-6 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)]">
                        <div class="pb-4 border-b border-[#EDF1F5]">
                            <h2 class="text-[16px] font-bold text-[#11161C]">Jalankan PyInstaller Build</h2>
                            <p class="text-[13px] text-[#525D6B] mt-0.5">Kompilasi workspace terisolasi menjadi file executable Windows (.exe).</p>
                        </div>

                        <form method="POST" action="{{ route('builder.builds.store', $project) }}" class="mt-4 space-y-4">
                            @csrf
                            <div>
                                <label for="format" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                                    Format Distribusi
                                </label>
                                <select
                                    name="format"
                                    id="format"
                                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#7C8794] bg-white text-[13.5px] font-medium text-[#11161C] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/20 transition-colors cursor-pointer"
                                >
                                    <option value="onedir" selected>Mode onedir (Folder Distribusi Windows)</option>
                                    <option value="onefile">Mode onefile (Single Portable EXE)</option>
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label for="run_sync" class="flex items-start gap-2.5 min-h-[44px] p-3.5 rounded-xl border border-[#7C8794] bg-[#F6F8FA] hover:border-[#146C43] has-[:checked]:border-[#146C43] has-[:checked]:bg-[#ECF7F1]/70 cursor-pointer transition-colors">
                                    <input
                                        type="checkbox"
                                        id="run_sync"
                                        name="run_sync"
                                        value="1"
                                        class="mt-0.5 w-4 h-4 rounded accent-[#146C43] shrink-0 cursor-pointer"
                                    >
                                    <span class="min-w-0">
                                        <span class="block text-[13px] font-semibold text-[#11161C] leading-snug">Jalankan Langsung (Sync)</span>
                                        <span class="block text-[12px] text-[#525D6B] mt-0.5 leading-snug">Opsional. Jalur normal menggunakan queue async agar halaman tidak terblokir.</span>
                                    </span>
                                </label>

                                <label for="clean_build" class="flex items-start gap-2.5 min-h-[44px] p-3.5 rounded-xl border border-[#7C8794] bg-[#F6F8FA] hover:border-[#146C43] has-[:checked]:border-[#146C43] has-[:checked]:bg-[#ECF7F1]/70 cursor-pointer transition-colors">
                                    <input
                                        type="checkbox"
                                        id="clean_build"
                                        name="clean_build"
                                        value="1"
                                        class="mt-0.5 w-4 h-4 rounded accent-[#146C43] shrink-0 cursor-pointer"
                                    >
                                    <span class="min-w-0">
                                        <span class="block text-[13px] font-semibold text-[#11161C] leading-snug">Clean Build (abaikan cache PyInstaller)</span>
                                        <span class="block text-[12px] text-[#525D6B] mt-0.5 leading-snug">Opsional. Membangun ulang cache PyInstaller dari awal untuk konfigurasi ini.</span>
                                    </span>
                                </label>
                            </div>

                            {{-- Queue Worker Command Box --}}
                            <div
                                id="queue-worker-guide"
                                class="p-3.5 rounded-xl border {{ $latestIsQueued ? 'bg-[#FEF7E6] border-[#E7C87E] text-[#8A4B08]' : 'bg-[#F6F8FA] border-[#D8E0E9] text-[#46505C]' }}"
                            >
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                                    <div class="min-w-0 flex-1">
                                        <p class="text-[12.5px] font-semibold {{ $latestIsQueued ? 'text-[#8A4B08]' : 'text-[#11161C]' }}">
                                            @if ($latestIsQueued)
                                                Build #{{ $latestBuild->id }} menunggu di antrean queue '{{ $builderQueueName }}'. Jalankan worker di terminal:
                                            @else
                                                Perintah Queue Worker (jalur normal Async, queue '{{ $builderQueueName }}'):
                                            @endif
                                        </p>
                                        <div class="mt-2 rounded-lg bg-[#11161C] text-[#E6EDF3] px-3 py-2 border border-[#232D38] overflow-x-auto">
                                            <code id="queue-worker-command" class="font-mono text-[12px] whitespace-nowrap">{{ $workerCommand }}</code>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        id="copy-worker-cmd-btn"
                                        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[38px] px-3.5 rounded-xl bg-white border border-[#7C8794] hover:bg-[#F6F8FA] active:bg-[#E8EDF2] text-[#11161C] text-[12.5px] font-semibold shrink-0 cursor-pointer transition-colors"
                                    >
                                        <span id="copy-worker-cmd-label">Salin Perintah</span>
                                    </button>
                                </div>
                            </div>

                            <div class="flex justify-end pt-1">
                                <button
                                    type="submit"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13.5px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors cursor-pointer"
                                >
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polygon points="5 3 19 12 5 21 5 3"/>
                                    </svg>
                                    <span>Mulai Kompilasi Build</span>
                                </button>
                            </div>
                        </form>
                    </section>

                    {{-- Terminal Live Log Monitor & Telemetry --}}
                    <section class="p-5 sm:p-6 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)]">
                        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#EDF1F5]" data-live-region="builder-show-monitor-header">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span
                                    id="build-monitor-dot"
                                    class="w-2.5 h-2.5 rounded-full shrink-0 {{ $latestDotClass }}"
                                    aria-hidden="true"
                                ></span>
                                <h2 class="text-[16px] font-bold text-[#11161C] truncate">
                                    Build Monitor
                                    @if ($latestBuild)
                                        <span class="text-[12.5px] font-mono font-medium text-[#525D6B] ml-1">#{{ $latestBuild->id }} ({{ strtoupper($latestBuild->format) }})</span>
                                    @endif
                                </h2>
                            </div>

                            <div id="build-download-action">
                                @if ($latestBuild && $latestBuild->isSuccessful())
                                    <a
                                        href="{{ route('builder.builds.download', $latestBuild) }}"
                                        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[38px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                                    >
                                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                            <polyline points="7 10 12 15 17 10"/>
                                            <line x1="12" y1="15" x2="12" y2="3"/>
                                        </svg>
                                        <span>Unduh Executable (.exe)</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        {{-- Error Banner (shown when latest build failed with error message) --}}
                        @if ($latestBuild)
                            <div
                                id="build-error-banner"
                                role="alert"
                                class="{{ $latestBuild->error_message ? '' : 'hidden' }} mt-4 p-3.5 rounded-xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] text-[13px] font-medium break-words"
                            >
                                <span class="font-bold">Error Build:</span>
                                <span id="build-error-text">{{ $latestBuild->error_message }}</span>
                            </div>

                            {{-- Telemetry & Status Grid --}}
                            <div class="mt-4 p-4 rounded-xl bg-[#F6F8FA] border border-[#E2E7EE] space-y-3.5">
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-[12.5px]">
                                    <div>
                                        <span class="block text-[11.5px] text-[#525D6B] mb-1">Build Status</span>
                                        <span
                                            id="build-status-text"
                                            class="inline-flex items-center px-2 py-0.5 rounded-md border text-[11.5px] font-bold uppercase {{ $latestStatusBadgeClass }}"
                                        >{{ $latestBuild->status }}</span>
                                    </div>
                                    <div>
                                        <span class="block text-[11.5px] text-[#525D6B] mb-1">Build Mode</span>
                                        <span class="font-mono font-semibold text-[#11161C]" id="build-mode-text">
                                            {{ strtoupper($latestBuild->format) }} / {{ ucfirst($latestBuild->execution_mode ?? 'async') }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="block text-[11.5px] text-[#525D6B] mb-1">Cache</span>
                                        <span
                                            id="build-cache-badge"
                                            class="inline-flex items-center px-2 py-0.5 rounded-md border text-[11.5px] font-semibold {{ $latestCacheBadgeClass }}"
                                        >{{ $latestBuild->cache_status_label }}</span>
                                    </div>
                                    <div>
                                        <span class="block text-[11.5px] text-[#525D6B] mb-1">Clean Build</span>
                                        <span class="font-semibold text-[#11161C]" id="build-clean-build-text">
                                            {{ $latestBuild->clean_build ? 'Ya' : 'Tidak' }}
                                        </span>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-[#E2E7EE] grid grid-cols-2 sm:grid-cols-4 gap-3 text-[12.5px]">
                                    <div>
                                        <span class="block text-[11.5px] text-[#525D6B]">Analysis Duration</span>
                                        <span class="font-mono font-semibold text-[#11161C] tabular-nums" id="build-analysis-duration">
                                            {{ $latestBuild->formatted_analysis_duration ?? '-' }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="block text-[11.5px] text-[#525D6B]">Packaging Duration</span>
                                        <span class="font-mono font-semibold text-[#11161C] tabular-nums" id="build-packaging-duration">
                                            {{ $latestBuild->formatted_packaging_duration ?? '-' }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="block text-[11.5px] text-[#525D6B]">Total Duration</span>
                                        <span class="font-mono font-semibold text-[#11161C] tabular-nums" id="build-total-duration">
                                            {{ $latestBuild->formatted_total_duration ?? '-' }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="block text-[11.5px] text-[#525D6B]">Ukuran Artifact</span>
                                        <span class="font-mono font-semibold text-[#11161C] tabular-nums" id="build-artifact-size">
                                            {{ $latestBuild->formatted_artifact_size ?? '-' }}
                                        </span>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-[#E2E7EE] grid grid-cols-1 sm:grid-cols-3 gap-2 text-[12px] text-[#46505C]">
                                    <div>
                                        <span class="text-[#525D6B]">Exit Code:</span>
                                        <span class="font-mono font-semibold text-[#11161C] ml-1" id="build-exit-code">{{ $latestBuild->exit_code ?? '-' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-[#525D6B]">Mulai:</span>
                                        <span class="font-mono text-[#46505C] ml-1" id="build-started-at">{{ $latestBuild->started_at?->format('H:i:s d/m/Y') ?? '-' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-[#525D6B]">Selesai:</span>
                                        <span class="font-mono text-[#46505C] ml-1" id="build-finished-at">{{ $latestBuild->finished_at?->format('H:i:s d/m/Y') ?? '-' }}</span>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Dark Jet-Ink Terminal Window --}}
                        <div class="mt-4 rounded-xl bg-[#11161C] text-[#E6EDF3] border border-[#232D38] overflow-hidden flex flex-col">
                            <pre class="p-4 overflow-y-auto h-[320px] sm:h-[360px] leading-relaxed whitespace-pre-wrap break-words select-all font-mono text-[12px]" id="build-terminal-log">@if ($latestBuild && $latestBuild->log_path && file_exists($latestBuild->log_path)){{ file_get_contents($latestBuild->log_path) }}@elseif ($latestIsQueued)[QUEUE] Build #{{ $latestBuild->id }} berada di antrean ({{ $builderQueueName }}). Menunggu worker memproses...@elseif ($latestIsActive)[INFO] Build #{{ $latestBuild->id }} sedang berjalan. Menunggu output log PyInstaller...@else[INFO] Tidak ada proses build yang sedang aktif. Klik 'Mulai Kompilasi Build' untuk menghasilkan .exe.@endif</pre>
                            <div class="px-4 py-2.5 bg-[#182029] border-t border-[#26313E] text-[12px] text-[#A8B5C4] flex flex-wrap justify-between items-center gap-2">
                                <div class="flex items-center gap-2">
                                    <span>Terminal Log Live Stream (Sanitized)</span>
                                    <span id="log-polling-indicator" class="font-mono text-[#A8B5C4]">{{ $latestIsActive ? 'polling...' : 'idle' }}</span>
                                </div>
                                <button
                                    type="button"
                                    id="copy-build-log-btn"
                                    class="inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[36px] px-3 rounded-lg bg-[#24303D] hover:bg-[#314050] text-[#E6EDF3] font-semibold text-[12px] transition-colors cursor-pointer"
                                >
                                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="9" y="9" width="13" height="13" rx="2" ry="2"/>
                                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                                    </svg>
                                    <span id="copy-build-log-label">Salin Log</span>
                                </button>
                            </div>
                        </div>
                    </section>

                    {{-- Riwayat Build --}}
                    <section class="p-5 sm:p-6 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)]" data-live-region="builder-show-builds">
                        <h2 class="text-[16px] font-bold text-[#11161C] pb-3.5 border-b border-[#EDF1F5]">
                            Riwayat Kompilasi (Build History)
                        </h2>
                        @if ($project->builds->isEmpty())
                            <div class="py-8 text-center">
                                <p class="text-[13.5px] font-medium text-[#11161C]">Belum ada riwayat build untuk proyek ini</p>
                                <p class="text-[12.5px] text-[#525D6B] mt-1">Klik tombol Mulai Kompilasi Build di atas untuk memulai paket pertama.</p>
                            </div>
                        @else
                            <div class="mt-2 divide-y divide-[#EDF1F5]">
                                @foreach ($project->builds as $b)
                                    @php
                                        $buildPill = $b->isSuccessful()
                                            ? 'bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]'
                                            : ($b->isActive()
                                                ? 'bg-[#FEF7E6] text-[#8A4B08] border-[#E7C87E]'
                                                : ($b->status === 'failed'
                                                    ? 'bg-[#FFF1F4] text-[#B5143E] border-[#F2B6C6]'
                                                    : 'bg-[#F2F5F8] text-[#46505C] border-[#D8E0E9]'));
                                        $historyCachePill = $b->cache_hit === true
                                            ? 'bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]'
                                            : 'bg-[#F2F5F8] text-[#46505C] border-[#D8E0E9]';
                                    @endphp
                                    <div data-live-item="builder-build-{{ $b->id }}" class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-[13px]">
                                        <div class="space-y-1.5 min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-mono font-bold text-[#11161C] tabular-nums">#{{ $b->id }}</span>
                                                <span class="px-2 py-0.5 rounded-md border text-[11.5px] uppercase font-semibold {{ $buildPill }}">
                                                    {{ $b->status }}
                                                </span>
                                                <span class="px-2 py-0.5 rounded-md border border-[#D8E0E9] bg-[#F6F8FA] text-[#11161C] font-mono text-[11.5px] font-semibold">
                                                    {{ strtoupper($b->format) }} / {{ ucfirst($b->execution_mode ?? 'async') }}
                                                </span>
                                                @if ($b->cache_hit !== null)
                                                    <span class="px-2 py-0.5 rounded-md border text-[11.5px] font-semibold {{ $historyCachePill }}">
                                                        {{ $b->cache_status_label }}
                                                    </span>
                                                @endif
                                                <span class="text-[12px] {{ $b->clean_build ? 'text-[#8A4B08] font-semibold' : 'text-[#525D6B]' }}">
                                                    Clean: {{ $b->clean_build ? 'Ya' : 'Tidak' }}
                                                </span>
                                            </div>

                                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[12px] text-[#525D6B] font-mono tabular-nums">
                                                @if ($b->formatted_analysis_duration)
                                                    <span>Analysis: <strong class="text-[#11161C]">{{ $b->formatted_analysis_duration }}</strong></span>
                                                @endif
                                                @if ($b->formatted_packaging_duration)
                                                    <span>Packaging: <strong class="text-[#11161C]">{{ $b->formatted_packaging_duration }}</strong></span>
                                                @endif
                                                @if ($b->formatted_total_duration)
                                                    <span>Total: <strong class="text-[#11161C]">{{ $b->formatted_total_duration }}</strong></span>
                                                @endif
                                                @if ($b->formatted_artifact_size)
                                                    <span>Ukuran: <strong class="text-[#11161C]">{{ $b->formatted_artifact_size }}</strong></span>
                                                @endif
                                                <span>{{ ($b->started_at ?? $b->created_at)?->diffForHumans() }}</span>
                                            </div>

                                            @if ($b->status === 'failed' && $b->error_message)
                                                <p class="text-[12px] text-[#B5143E] break-words">
                                                    {{ \Illuminate\Support\Str::limit($b->error_message, 160) }}
                                                </p>
                                            @endif
                                        </div>

                                        @if ($b->isSuccessful())
                                            <a
                                                href="{{ route('builder.builds.download', $b) }}"
                                                class="inline-flex items-center justify-center gap-1 min-h-[44px] sm:min-h-[38px] px-3 rounded-lg text-[#146C43] hover:text-[#0E5636] hover:bg-[#ECF7F1] font-semibold transition-colors shrink-0 self-start sm:self-center"
                                            >
                                                Unduh
                                            </a>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>
                </div>

                {{-- Right Column (4): Parameters, Revisions, Cleanup --}}
                <aside class="lg:col-span-4 space-y-6 min-w-0" aria-label="Detail konfigurasi dan sumber daya">
                    {{-- Kartu Info Konfigurasi --}}
                    <section class="p-5 sm:p-6 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)]" data-live-region="builder-show-parameters">
                        <h2 class="text-[16px] font-bold text-[#11161C] pb-3.5 border-b border-[#EDF1F5]">Parameter Terkini</h2>
                        <dl class="mt-4 space-y-3.5 text-[13px]">
                            <div>
                                <dt class="text-[#525D6B] text-[12px]">Nama Display</dt>
                                <dd class="font-semibold text-[#11161C] mt-0.5">{{ $project->name }}</dd>
                            </div>
                            @php
                                $appIconLabel = $iconSummary['app_icon'] ?? ($project->configuration['icon'] ?? 'heart.ico');
                                $trayIconLabel = $iconSummary['tray_icon'] ?? ($project->configuration['tray_icon'] ?? $appIconLabel);
                                $appPreviewUrl = $iconSummary['app_preview_url'] ?? null;
                                $trayPreviewUrl = $iconSummary['tray_preview_url'] ?? null;
                                $isSeparateTray = $iconSummary['is_separate_tray'] ?? (strtolower((string) $appIconLabel) !== strtolower((string) $trayIconLabel));
                            @endphp
                            <div>
                                <dt class="text-[#525D6B] text-[12px]">Ikon Aplikasi (Desktop & Taskbar)</dt>
                                <dd class="mt-1 flex items-center gap-2 font-mono text-[12px] font-semibold text-[#11161C] break-all">
                                    @if ($appPreviewUrl)
                                        <img
                                            src="{{ $appPreviewUrl }}"
                                            alt="Ikon aplikasi {{ $appIconLabel }}"
                                            width="20"
                                            height="20"
                                            class="w-5 h-5 rounded border border-[#E2E7EE] bg-[#F6F8FA] object-contain p-0.5 shrink-0"
                                        >
                                    @endif
                                    <span>{{ $appIconLabel }}</span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[#525D6B] text-[12px]">Ikon System Tray</dt>
                                <dd class="mt-1 flex flex-wrap items-center gap-2 font-mono text-[12px] font-semibold text-[#11161C] break-all">
                                    @if ($trayPreviewUrl)
                                        <img
                                            src="{{ $trayPreviewUrl }}"
                                            alt="Ikon system tray {{ $trayIconLabel }}"
                                            width="20"
                                            height="20"
                                            class="w-5 h-5 rounded border border-[#E2E7EE] bg-[#F6F8FA] object-contain p-0.5 shrink-0"
                                        >
                                    @endif
                                    <span>{{ $trayIconLabel }}</span>
                                    <span class="font-sans text-[11px] font-semibold px-2 py-0.5 rounded-md {{ $isSeparateTray ? 'bg-[#EEF4FA] text-[#1E4E79] border border-[#C8DAEC]' : 'bg-[#F2F5F8] text-[#525D6B] border border-[#E2E7EE]' }}">
                                        {{ $isSeparateTray ? 'Terpisah' : 'Sama dengan Aplikasi' }}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[#525D6B] text-[12px]">Interval Screenshot</dt>
                                <dd class="font-semibold text-[#11161C] mt-0.5 tabular-nums">{{ $project->configuration['interval_seconds'] ?? 3 }} Detik</dd>
                            </div>
                            <div>
                                <dt class="text-[#525D6B] text-[12px]">Format & Kualitas Gambar</dt>
                                <dd class="font-semibold text-[#11161C] mt-0.5 tabular-nums">
                                    {{ strtoupper($project->configuration['image_format'] ?? 'jpg') }} ({{ $project->configuration['jpg_quality'] ?? 80 }}%)
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[#525D6B] text-[12px]">Auto Start (Windows Registry)</dt>
                                <dd class="font-semibold mt-0.5 {{ !empty($project->features['auto_start']) ? 'text-[#0D5636]' : 'text-[#525D6B]' }}">
                                    {{ !empty($project->features['auto_start']) ? 'Aktif (Opt-in)' : 'Nonaktif' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[#525D6B] text-[12px]">Tray Notification</dt>
                                <dd class="font-semibold mt-0.5 {{ $trayNotifActive ? 'text-[#0D5636]' : 'text-[#525D6B]' }}">
                                    {{ $trayNotifActive ? 'Aktif' : 'Nonaktif' }}
                                </dd>
                            </div>
                            <div class="pt-3 border-t border-[#EDF1F5]">
                                <dt class="text-[#525D6B] text-[12px]">Supabase Project URL</dt>
                                <dd class="mt-1 px-2.5 py-1.5 rounded-lg bg-[#F6F8FA] border border-[#EDF1F5] font-mono text-[12px] text-[#46505C] break-all">
                                    {{ $project->configuration['supabase_url'] ?? '-' }}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    {{-- Riwayat Revisi --}}
                    <section class="p-5 sm:p-6 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)]" data-live-region="builder-show-revisions">
                        <h2 class="text-[16px] font-bold text-[#11161C] pb-3.5 border-b border-[#EDF1F5]">Riwayat Revisi (Snapshots)</h2>
                        @if ($project->revisions->isEmpty())
                            <p class="text-[13px] text-[#525D6B] py-4 text-center">Belum ada snapshot revisi tercatat.</p>
                        @else
                            <div class="mt-2 divide-y divide-[#EDF1F5]">
                                @foreach ($project->revisions as $rev)
                                    <div data-live-item="builder-rev-{{ $rev->id }}" class="py-3.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] text-[11.5px] font-bold font-mono tabular-nums">
                                                Revisi #{{ $rev->revision_number }}
                                            </span>
                                            <span class="text-[11.5px] text-[#525D6B] font-mono">{{ $rev->created_at->diffForHumans() }}</span>
                                        </div>
                                        <p class="text-[12.5px] text-[#46505C] mt-1.5 leading-relaxed">{{ $rev->change_summary }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>

                    {{-- Kartu Manajemen Sumber Daya Supabase --}}
                    <section class="p-5 sm:p-6 rounded-2xl border border-[#F2B6C6] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)]">
                        <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-[#EDF1F5]">
                            <h2 class="text-[16px] font-bold text-[#11161C]">Sumber Daya Supabase</h2>
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E]">
                                Storage & Cloud
                            </span>
                        </div>
                        <p class="text-[13px] text-[#46505C] mt-3 leading-relaxed">
                            Hapus rekaman database screenshot, file gambar storage, atau akun pengguna di Supabase untuk menghemat kuota cloud.
                        </p>
                        <div class="mt-4 pt-3.5 border-t border-[#EDF1F5]">
                            <button
                                type="button"
                                onclick="openCleanupModal(null, this)"
                                class="w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-xl bg-[#FFF1F4] hover:bg-[#FFE4EB] active:bg-[#FFD6E1] border border-[#F2B6C6] text-[#B5143E] text-[13px] font-semibold transition-colors cursor-pointer"
                            >
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="3 6 5 6 21 6"/>
                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                </svg>
                                <span>Bersihkan Data Supabase</span>
                            </button>
                        </div>
                    </section>
                </aside>
            </div>
        </div>
    </div>

    @include('builder.partials.cleanup-modal')

    <script>
        (function() {
            const bindCopy = (btnId, labelId, sourceId, defaultText, copiedText) => {
                const btn = document.getElementById(btnId);
                const label = document.getElementById(labelId);
                const source = document.getElementById(sourceId);
                if (!btn || !source) return;

                btn.addEventListener('click', async () => {
                    try {
                        await navigator.clipboard.writeText((source.textContent || '').trim());
                        if (label) {
                            label.textContent = copiedText;
                            setTimeout(() => {
                                label.textContent = defaultText;
                            }, 2000);
                        }
                    } catch (_) {
                        if (label) {
                            label.textContent = 'Gagal Menyalin';
                            setTimeout(() => {
                                label.textContent = defaultText;
                            }, 2000);
                        }
                    }
                });
            };

            bindCopy('copy-build-log-btn', 'copy-build-log-label', 'build-terminal-log', 'Salin Log', 'Log Tersalin');
            bindCopy('copy-worker-cmd-btn', 'copy-worker-cmd-label', 'queue-worker-command', 'Salin Perintah', 'Perintah Tersalin');
        })();
    </script>

    @if ($latestBuild && $latestIsActive)
    <script>
        (function() {
            const statusUrl = "{{ route('builder.builds.status', $latestBuild) }}";
            const terminalEl = document.getElementById('build-terminal-log');
            const statusTextEl = document.getElementById('build-status-text');
            const dotEl = document.getElementById('build-monitor-dot');
            const modeTextEl = document.getElementById('build-mode-text');
            const cacheBadgeEl = document.getElementById('build-cache-badge');
            const cleanBuildEl = document.getElementById('build-clean-build-text');
            const analysisEl = document.getElementById('build-analysis-duration');
            const packagingEl = document.getElementById('build-packaging-duration');
            const totalEl = document.getElementById('build-total-duration');
            const sizeEl = document.getElementById('build-artifact-size');
            const exitCodeEl = document.getElementById('build-exit-code');
            const startedAtEl = document.getElementById('build-started-at');
            const finishedAtEl = document.getElementById('build-finished-at');
            const errorBannerEl = document.getElementById('build-error-banner');
            const errorTextEl = document.getElementById('build-error-text');
            const downloadActionEl = document.getElementById('build-download-action');
            const indicatorEl = document.getElementById('log-polling-indicator');

            const statusBadgeStyles = {
                succeeded: 'inline-flex items-center px-2 py-0.5 rounded-md border text-[11.5px] font-bold uppercase bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]',
                queued: 'inline-flex items-center px-2 py-0.5 rounded-md border text-[11.5px] font-bold uppercase bg-[#FEF7E6] text-[#8A4B08] border-[#E7C87E]',
                preparing: 'inline-flex items-center px-2 py-0.5 rounded-md border text-[11.5px] font-bold uppercase bg-[#FEF7E6] text-[#8A4B08] border-[#E7C87E]',
                building: 'inline-flex items-center px-2 py-0.5 rounded-md border text-[11.5px] font-bold uppercase bg-[#FEF7E6] text-[#8A4B08] border-[#E7C87E]',
                failed: 'inline-flex items-center px-2 py-0.5 rounded-md border text-[11.5px] font-bold uppercase bg-[#FFF1F4] text-[#B5143E] border-[#F2B6C6]',
            };

            const dotStyles = {
                succeeded: 'w-2.5 h-2.5 rounded-full shrink-0 bg-[#127448]',
                queued: 'w-2.5 h-2.5 rounded-full shrink-0 bg-[#8A4B08]',
                preparing: 'w-2.5 h-2.5 rounded-full shrink-0 bg-[#8A4B08]',
                building: 'w-2.5 h-2.5 rounded-full shrink-0 bg-[#8A4B08]',
                failed: 'w-2.5 h-2.5 rounded-full shrink-0 bg-[#B5143E]',
            };

            const isTerminalStatus = (status) => ['succeeded', 'failed', 'cancelled'].includes(status);
            let pollingStopped = false;

            const pollOnce = async () => {
                if (pollingStopped) return;
                try {
                    if (indicatorEl) indicatorEl.textContent = 'polling...';
                    const res = await fetch(statusUrl, {
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) return;
                    const data = await res.json();

                    if (statusTextEl && data.status) {
                        statusTextEl.textContent = data.status;
                        statusTextEl.className = statusBadgeStyles[data.status] || statusBadgeStyles.queued;
                    }
                    if (dotEl && data.status) {
                        dotEl.className = dotStyles[data.status] || 'w-2.5 h-2.5 rounded-full shrink-0 bg-[#7C8794]';
                    }
                    if (modeTextEl && data.format) {
                        const mode = data.execution_mode ? (data.execution_mode.charAt(0).toUpperCase() + data.execution_mode.slice(1)) : 'Async';
                        modeTextEl.textContent = `${String(data.format).toUpperCase()} / ${mode}`;
                    }
                    if (cacheBadgeEl) {
                        if (data.cache_hit === true) {
                            cacheBadgeEl.textContent = 'Cache Hit';
                            cacheBadgeEl.className = 'inline-flex items-center px-2 py-0.5 rounded-md border text-[11.5px] font-semibold bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]';
                        } else if (data.cache_hit === false) {
                            cacheBadgeEl.textContent = 'Cache Miss';
                            cacheBadgeEl.className = 'inline-flex items-center px-2 py-0.5 rounded-md border text-[11.5px] font-semibold bg-[#F2F5F8] text-[#46505C] border-[#D8E0E9]';
                        } else {
                            cacheBadgeEl.textContent = '-';
                            cacheBadgeEl.className = 'inline-flex items-center py-0.5 rounded-md border text-[11.5px] font-semibold bg-transparent text-[#525D6B] border-transparent px-0';
                        }
                    }
                    if (cleanBuildEl) {
                        cleanBuildEl.textContent = data.clean_build ? 'Ya' : 'Tidak';
                    }
                    if (analysisEl) analysisEl.textContent = data.formatted_analysis_duration || '-';
                    if (packagingEl) packagingEl.textContent = data.formatted_packaging_duration || '-';
                    if (totalEl) totalEl.textContent = data.formatted_total_duration || '-';
                    if (sizeEl) sizeEl.textContent = data.formatted_artifact_size || '-';
                    if (exitCodeEl) exitCodeEl.textContent = data.exit_code !== null && data.exit_code !== undefined ? String(data.exit_code) : '-';
                    if (startedAtEl && data.started_at_formatted) startedAtEl.textContent = data.started_at_formatted;
                    if (finishedAtEl && data.finished_at_formatted) finishedAtEl.textContent = data.finished_at_formatted;

                    if (data.error_message && errorBannerEl && errorTextEl) {
                        errorTextEl.textContent = data.error_message;
                        errorBannerEl.classList.remove('hidden');
                    }

                    if (data.log && terminalEl) {
                        terminalEl.textContent = data.log;
                        terminalEl.scrollTop = terminalEl.scrollHeight;
                    }

                    if (data.status === 'succeeded' && data.download_url && downloadActionEl && !downloadActionEl.querySelector('a')) {
                        const link = document.createElement('a');
                        link.href = data.download_url;
                        link.className = 'inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[38px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors';
                        link.textContent = 'Unduh Executable (.exe)';
                        downloadActionEl.replaceChildren(link);
                    }

                    if (isTerminalStatus(data.status)) {
                        pollingStopped = true;
                        clearInterval(pollInterval);
                        if (indicatorEl) indicatorEl.textContent = 'finished';
                        setTimeout(() => window.location.reload(), 1200);
                    }
                } catch (e) {
                    console.error('Polling error', e);
                }
            };

            const pollInterval = setInterval(pollOnce, 2000);
            setTimeout(pollOnce, 400);
        })();
    </script>
    @endif
@endsection
