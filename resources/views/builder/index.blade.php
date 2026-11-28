@extends('layouts.app')

@section('title', 'Application Builder - Xoose')

@php
    $activeMenu = 'builder';
    $totalProjects = $projects->count();
    $builtProjects = $projects->where('status', 'built')->count();
    $readyProjects = $projects->where('status', 'ready')->count();
    $buildingProjects = $projects->where('status', 'building')->count();
    $failedProjects = $projects->where('status', 'failed')->count();
    $activeTemplates = $templates->count();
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

                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-[13px] text-[#525D6B] min-w-0">
                    <a href="{{ route('dashboard') }}" class="hover:text-[#146C43] transition-colors truncate">Xoose</a>
                    <span class="text-[#7C8794]" aria-hidden="true">/</span>
                    <span class="text-[#11161C] font-semibold truncate">Application Builder</span>
                </nav>
            </div>

            <div class="flex flex-wrap items-center gap-2 sm:gap-2.5">
                <x-live-sync-badge :compact="true" class="shrink-0" />

                <button
                    type="button"
                    onclick="openCleanupModal(null, this)"
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] sm:min-h-[40px] px-3.5 rounded-xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] text-[13px] font-semibold hover:bg-[#FFE4EB] active:bg-[#FFD6E1] transition-colors"
                    title="Kelola dan hapus data screenshot atau user di Supabase untuk menghemat sumber daya"
                >
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                        <line x1="10" y1="11" x2="10" y2="17"/>
                        <line x1="14" y1="11" x2="14" y2="17"/>
                    </svg>
                    <span>Bersihkan Supabase</span>
                </button>

                <a
                    href="{{ route('builder.projects.create') }}"
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] sm:min-h-[40px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                >
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"/>
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    <span>Buat Proyek Baru</span>
                </a>
            </div>
        </div>
    </header>

    {{-- Main Emerald Studio Workspace --}}
    <div
        class="flex-1 overflow-y-auto bg-[#F5F7F9]"
        data-live-sync
        data-live-endpoint="{{ route('live-sync.revision') }}"
        data-live-channel="builder.index"
    >
        <div class="max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8">
            {{-- Page Heading --}}
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div>
                    <p class="text-[13px] font-semibold text-[#146C43]">Application Builder</p>
                    <h1 class="text-[24px] sm:text-[28px] font-bold tracking-[-0.025em] text-[#11161C] leading-tight mt-0.5">
                        Projects & Templates
                    </h1>
                    <p class="text-[14px] text-[#46505C] mt-1 max-w-2xl leading-relaxed">
                        Buat, kelola, kustomisasi, dan build aplikasi Windows (.exe) dari template LoveYou.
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

            {{-- Real Builder KPI Summary (Spotlight Card #1 + Calm White Cards #2-#3) --}}
            <section aria-label="Ringkasan proyek builder" data-live-region="builder-kpis">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    {{-- KPI #1: Spotlight Forest Emerald --}}
                    <div class="rounded-2xl border border-[#0E5636] bg-gradient-to-br from-[#0B4A2E] via-[#136942] to-[#17774B] p-5 text-white shadow-[0_10px_26px_-14px_rgba(14,86,54,0.45)]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-semibold text-[#E4F5EC]">Total Proyek</span>
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-white text-[#0E5636] shadow-[0_2px_6px_rgba(11,74,46,0.22)]" aria-hidden="true">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                                    <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                                    <line x1="12" y1="22.08" x2="12" y2="12"/>
                                </svg>
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-[28px] font-bold tracking-[-0.025em] text-white tabular-nums leading-none">{{ $totalProjects }}</span>
                            <span class="text-[12.5px] font-medium text-[#DCF2E6]">proyek terdaftar</span>
                        </div>
                        <p class="mt-2.5 text-[12.5px] text-[#E4F5EC]">
                            {{ $builtProjects }} paket selesai di-build
                        </p>
                    </div>

                    {{-- KPI #2: Status Distribusi --}}
                    <div class="rounded-2xl border border-[#E2E7EE] bg-white p-5 shadow-[0_1px_2px_rgba(17,22,28,0.03)]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-semibold text-[#46505C]">Siap Distribusi</span>
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#ECF7F1] text-[#0D5636] border border-[#CBE7D8]" aria-hidden="true">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-[28px] font-bold tracking-[-0.025em] text-[#11161C] tabular-nums leading-none">{{ $builtProjects }}</span>
                            <span class="text-[12.5px] font-medium text-[#525D6B]">paket executable</span>
                        </div>
                        <p class="mt-2.5 text-[12.5px] text-[#525D6B] tabular-nums">
                            @if ($buildingProjects > 0)
                                {{ $buildingProjects }} sedang kompilasi
                            @elseif ($failedProjects > 0)
                                {{ $failedProjects }} perlu pemeriksaan ulang
                            @else
                                {{ $readyProjects }} workspace siap di-build
                            @endif
                        </p>
                    </div>

                    {{-- KPI #3: Template Sumber --}}
                    <div class="rounded-2xl border border-[#E2E7EE] bg-white p-5 shadow-[0_1px_2px_rgba(17,22,28,0.03)]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-semibold text-[#46505C]">Template Sumber</span>
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#EEF4FA] text-[#1E4E79] border border-[#D4E3F1]" aria-hidden="true">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                    <polyline points="14 2 14 8 20 8"/>
                                </svg>
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-[28px] font-bold tracking-[-0.025em] text-[#11161C] tabular-nums leading-none">{{ $activeTemplates }}</span>
                            <span class="text-[12.5px] font-medium text-[#525D6B]">template aktif</span>
                        </div>
                        <p class="mt-2.5 text-[12.5px] text-[#525D6B]">
                            Basis build Windows PyInstaller
                        </p>
                    </div>
                </div>
            </section>

            {{-- Daftar Proyek Aktif --}}
            <section aria-labelledby="projects-list-heading" class="space-y-4" data-live-region="builder-projects">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <h2 id="projects-list-heading" class="text-[17px] font-bold text-[#11161C] tracking-[-0.015em]">
                            Daftar Proyek Aktif
                        </h2>
                        <span class="inline-flex items-center justify-center min-w-[26px] h-[24px] px-2 rounded-lg bg-[#E8EDF2] text-[#11161C] text-[12px] font-semibold tabular-nums">
                            {{ $totalProjects }}
                        </span>
                    </div>
                    <span class="text-[12.5px] text-[#525D6B] tabular-nums">{{ $totalProjects }} proyek terdaftar</span>
                </div>

                @if ($projects->isEmpty())
                    <div class="p-8 sm:p-12 text-center border-2 border-dashed border-[#7C8794] rounded-2xl bg-white">
                        <div class="w-12 h-12 mx-auto rounded-2xl bg-[#ECF7F1] text-[#146C43] flex items-center justify-center mb-3.5" aria-hidden="true">
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                            </svg>
                        </div>
                        <h3 class="text-[16px] font-bold text-[#11161C]">Belum ada proyek aplikasi</h3>
                        <p class="text-[13.5px] text-[#46505C] mt-1.5 max-w-md mx-auto leading-relaxed">
                            Mulai dengan memilih template LoveYou dan mengisi konfigurasi aplikasi pertama Anda.
                        </p>
                        <a
                            href="{{ route('builder.projects.create') }}"
                            class="mt-5 inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13.5px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                        >
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                <line x1="12" y1="5" x2="12" y2="19"/>
                                <line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                            <span>Buat Proyek Pertama</span>
                        </a>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                        @foreach ($projects as $project)
                            @php
                                $statusStyle = match ($project->status) {
                                    'built' => ['pill' => 'bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]', 'dot' => 'bg-[#127448]', 'label' => 'Built'],
                                    'building' => ['pill' => 'bg-[#FEF7E6] text-[#8A4B08] border-[#E7C87E]', 'dot' => 'bg-[#8A4B08]', 'label' => 'Building'],
                                    'ready' => ['pill' => 'bg-[#EEF4FA] text-[#1E4E79] border-[#C8DAEC]', 'dot' => 'bg-[#1E4E79]', 'label' => 'Ready'],
                                    'failed' => ['pill' => 'bg-[#FFF1F4] text-[#B5143E] border-[#F2B6C6]', 'dot' => 'bg-[#B5143E]', 'label' => 'Failed'],
                                    default => ['pill' => 'bg-[#F2F5F8] text-[#46505C] border-[#D8E0E9]', 'dot' => 'bg-[#525D6B]', 'label' => ucfirst($project->status ?? 'Draft')],
                                };
                                $latestBuild = $project->latestBuild;
                                $latestRevisionNumber = $project->latestRevision?->revision_number ?? $project->revisions->first()?->revision_number ?? 1;
                                $iconName = $project->configuration['icon'] ?? 'heart.ico';
                                $iconType = str_contains($iconName, 'chrome') ? 'chrome' : (str_contains($iconName, 'custom') ? 'custom' : 'heart');
                                $iconLabel = match ($iconType) {
                                    'chrome' => 'Chrome',
                                    'custom' => 'Custom',
                                    default => 'Heart',
                                };
                            @endphp
                            <article data-live-item="builder-project-{{ $project->id }}" class="dashboard-card-interactive p-5 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] hover:border-[#146C43]/65 hover:shadow-[0_10px_24px_-14px_rgba(17,22,28,0.16)] flex flex-col justify-between min-w-0">
                                <div>
                                    <div class="flex items-start justify-between gap-3 mb-3.5">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                                <span class="text-[11.5px] font-mono font-medium text-[#525D6B]">
                                                    {{ $project->template->name ?? 'Template' }}
                                                </span>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[11px] font-medium rounded-md bg-[#F6F8FA] border border-[#E2E7EE] text-[#46505C]">
                                                    @if ($iconType === 'chrome')
                                                        <svg class="w-3 h-3 text-[#1E4E79] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                            <circle cx="12" cy="12" r="9"/>
                                                            <circle cx="12" cy="12" r="3.5"/>
                                                        </svg>
                                                    @elseif ($iconType === 'custom')
                                                        <svg class="w-3 h-3 text-[#146C43] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                                                        </svg>
                                                    @else
                                                        <svg class="w-3 h-3 text-[#B5143E] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78z"/>
                                                        </svg>
                                                    @endif
                                                    <span>{{ $iconLabel }}</span>
                                                </span>
                                            </div>
                                            <h3 class="text-[16.5px] font-bold text-[#11161C] leading-snug truncate">
                                                {{ $project->name }}
                                            </h3>
                                            <code class="text-[12px] text-[#525D6B] font-mono block truncate mt-0.5">{{ $project->slug }}</code>
                                        </div>

                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11.5px] font-semibold rounded-lg border shrink-0 {{ $statusStyle['pill'] }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $statusStyle['dot'] }}" aria-hidden="true"></span>
                                            <span>{{ $statusStyle['label'] }}</span>
                                        </span>
                                    </div>

                                    <dl class="mt-4 pt-3.5 border-t border-[#EDF1F5] text-[12.5px] space-y-2">
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="text-[#525D6B]">Interval Capture</dt>
                                            <dd class="font-semibold text-[#11161C] tabular-nums">
                                                {{ $project->configuration['interval_seconds'] ?? 3 }}s ({{ strtoupper($project->configuration['image_format'] ?? 'jpg') }})
                                            </dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="text-[#525D6B]">Windows Startup</dt>
                                            <dd class="font-semibold {{ !empty($project->features['auto_start']) ? 'text-[#0D5636]' : 'text-[#525D6B]' }}">
                                                {{ !empty($project->features['auto_start']) ? 'Aktif' : 'Nonaktif' }}
                                            </dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="text-[#525D6B]">Revisi Terkini</dt>
                                            <dd class="font-semibold text-[#11161C] font-mono tabular-nums">#{{ $latestRevisionNumber }}</dd>
                                        </div>
                                        @if ($latestBuild)
                                            <div class="flex items-center justify-between gap-2 pt-2 border-t border-[#EDF1F5]">
                                                <dt class="text-[#525D6B]">Build Terakhir</dt>
                                                <dd class="font-semibold tabular-nums {{ $latestBuild->isSuccessful() ? 'text-[#0D5636]' : ($latestBuild->status === 'failed' ? 'text-[#B5143E]' : 'text-[#46505C]') }}">
                                                    #{{ $latestBuild->id }} ({{ ucfirst($latestBuild->status) }})
                                                </dd>
                                            </div>
                                        @endif
                                    </dl>
                                </div>

                                <div class="mt-5 pt-3.5 border-t border-[#EDF1F5] flex items-center justify-between gap-2">
                                    <a
                                        href="{{ route('builder.projects.show', $project) }}"
                                        class="inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[36px] px-3 -ml-1.5 rounded-xl text-[13px] font-semibold text-[#146C43] hover:text-[#0E5636] hover:bg-[#ECF7F1] transition-colors"
                                    >
                                        <span>Kelola & Build</span>
                                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M9 18l6-6-6-6"/>
                                        </svg>
                                    </a>

                                    <div class="flex items-center gap-1.5">
                                        <a
                                            href="{{ route('builder.editor.show', $project) }}"
                                            class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] sm:min-w-[36px] sm:min-h-[36px] rounded-xl text-[#46505C] hover:text-[#11161C] hover:bg-[#F6F8FA] border border-transparent hover:border-[#E2E7EE] transition-colors"
                                            title="Edit File Template"
                                            aria-label="Edit file template untuk {{ $project->name }}"
                                        >
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                            </svg>
                                        </a>

                                        <form method="POST" action="{{ route('builder.projects.destroy', $project) }}" onsubmit="return confirm('Hapus proyek ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] sm:min-w-[36px] sm:min-h-[36px] rounded-xl text-[#46505C] hover:text-[#B5143E] hover:bg-[#FFF1F4] border border-transparent hover:border-[#F2B6C6] transition-colors"
                                                title="Hapus Proyek"
                                                aria-label="Hapus proyek {{ $project->name }}"
                                            >
                                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <polyline points="3 6 5 6 21 6"/>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Template Sumber Terdaftar --}}
            <section aria-labelledby="templates-heading" class="pt-6 border-t border-[#E2E7EE] space-y-4" data-live-region="builder-templates">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="templates-heading" class="text-[17px] font-bold text-[#11161C] tracking-[-0.015em]">
                        Template Sumber Terdaftar
                    </h2>
                    <span class="text-[12.5px] text-[#525D6B] tabular-nums">{{ $activeTemplates }} template tersedia</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    @foreach ($templates as $tmpl)
                        <div data-live-item="builder-template-{{ $tmpl->id }}" class="p-5 sm:p-6 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] flex flex-col justify-between min-w-0">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <h3 class="text-[16px] font-bold text-[#11161C]">{{ $tmpl->name }}</h3>
                                    <span class="px-2.5 py-0.5 text-[11.5px] font-mono font-semibold rounded-md bg-[#F2F5F8] border border-[#E2E7EE] text-[#46505C]">
                                        v{{ $tmpl->version }}
                                    </span>
                                </div>
                                <p class="text-[13.5px] text-[#46505C] leading-relaxed">{{ $tmpl->description }}</p>
                                <div class="mt-3.5 px-3 py-2 rounded-xl bg-[#F6F8FA] border border-[#EDF1F5] text-[12px] font-mono text-[#525D6B] truncate" title="{{ $tmpl->source_path }}">
                                    Source: {{ $tmpl->source_path }}
                                </div>
                            </div>
                            <div class="mt-4 pt-4 border-t border-[#EDF1F5]">
                                <a
                                    href="{{ route('builder.projects.create', ['template_id' => $tmpl->id]) }}"
                                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[38px] px-4 rounded-xl bg-[#ECF7F1] hover:bg-[#DCF0E5] border border-[#A7D9BF] text-[#0D5636] text-[13px] font-semibold transition-colors"
                                >
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                        <line x1="12" y1="5" x2="12" y2="19"/>
                                        <line x1="5" y1="12" x2="19" y2="12"/>
                                    </svg>
                                    <span>Gunakan Template Ini</span>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>

    @include('builder.partials.cleanup-modal')
@endsection
