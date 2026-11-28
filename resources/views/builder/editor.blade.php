@extends('layouts.app')

@section('title', 'Template Editor - ' . $project->name)

@php
    $activeMenu = 'builder';
    $editorRevisionStats = $project->revisions()
        ->selectRaw('COUNT(*) as total, MAX(revision_number) as max_rev, MAX(updated_at) as max_updated_at')
        ->first();
    $editorVersionToken = sha1((string) json_encode([
        'name' => $project->name,
        'status' => $project->status,
        'features' => $project->features ?? [],
        'configuration' => $project->configuration ?? [],
        'updated_at' => $project->updated_at?->toIso8601String(),
        'revision_count' => (int) ($editorRevisionStats?->total ?? 0),
        'latest_revision' => (int) ($editorRevisionStats?->max_rev ?? 0),
        'revision_updated_at' => $editorRevisionStats?->max_updated_at,
        'selected_file' => $selectedFile,
        'content_hash' => sha1((string) $content),
    ]));
@endphp

@section('content')
    <div
        class="h-full flex flex-col overflow-hidden bg-[#F5F7F9]"
        data-live-sync
        data-live-endpoint="{{ route('live-sync.revision') }}"
        data-live-channel="builder.editor"
        data-live-params='@json(["project_id" => $project->id])'
    >
        {{-- Top Bar --}}
        <header class="shrink-0 bg-white border-b border-[#E2E7EE] px-4 sm:px-6 lg:px-8 py-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-start sm:items-center gap-2.5 min-w-0">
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

                    <div class="min-w-0">
                        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-[12px] text-[#525D6B]">
                            <a href="{{ route('builder.projects.index') }}" class="hover:text-[#146C43] transition-colors">Application Builder</a>
                            <span class="text-[#7C8794]" aria-hidden="true">/</span>
                            <a href="{{ route('builder.projects.show', $project) }}" class="hover:text-[#146C43] transition-colors truncate max-w-[160px] sm:max-w-none">{{ $project->name }}</a>
                            <span class="text-[#7C8794]" aria-hidden="true">/</span>
                            <span class="text-[#11161C] font-semibold">Restricted Code Editor</span>
                        </nav>
                        <h1 class="text-[18px] sm:text-[20px] font-bold tracking-[-0.02em] text-[#11161C] leading-snug mt-0.5">
                            Editor Template Terkontrol
                        </h1>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <x-live-sync-badge :compact="true" class="shrink-0" />

                    <span class="inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1.5 rounded-xl bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] text-[12px] font-semibold">
                        <svg class="w-3.5 h-3.5 text-[#146C43] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        </svg>
                        <span>Sandbox Terisolasi (Auto-Backup)</span>
                    </span>
                    <a
                        href="{{ route('builder.projects.show', $project) }}"
                        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[38px] px-3.5 rounded-xl bg-white border border-[#7C8794] text-[13px] font-semibold text-[#11161C] hover:bg-[#F6F8FA] active:bg-[#E8EDF2] transition-colors"
                    >
                        Kembali ke Proyek
                    </a>
                </div>
            </div>
        </header>

        {{-- Flash Messages --}}
        @if (session('success'))
            <div role="status" class="shrink-0 px-4 sm:px-6 lg:px-8 py-3 bg-[#ECF7F1] border-b border-[#A7D9BF] text-[#0D5636] text-[13px] font-medium flex items-center gap-2">
                <svg class="w-4 h-4 text-[#146C43] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div role="alert" class="shrink-0 px-4 sm:px-6 lg:px-8 py-3 bg-[#FFF1F4] border-b border-[#F2B6C6] text-[#B5143E] text-[13px] font-medium flex items-center gap-2">
                <svg class="w-4 h-4 text-[#B5143E] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- Editor-Safe Live Sync Marker & Polite Reload Banner --}}
        <div
            class="sr-only"
            aria-hidden="true"
            data-live-region="builder-editor-version"
            data-live-mode="notify"
            data-live-version="{{ $editorVersionToken }}"
        ></div>

        <div
            data-live-update-banner="builder-editor-version"
            role="status"
            aria-live="polite"
            aria-hidden="true"
            hidden
            class="hidden shrink-0 px-4 sm:px-6 lg:px-8 py-3 bg-[#ECF7F1] border-b border-[#A7D9BF] text-[#0D5636]"
        >
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-2.5 min-w-0">
                    <span class="mt-1.5 w-2 h-2 rounded-full bg-[#127448] shrink-0" aria-hidden="true"></span>
                    <p data-live-update-message class="text-[13px] font-medium leading-relaxed">
                        File atau revisi proyek ini telah diperbarui di sesi lain. Kode yang sedang Anda tulis tetap aman; muat ulang untuk membuka versi terbaru.
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        data-live-reload-btn
                        class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[36px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13px] font-semibold transition-colors"
                    >
                        Muat Ulang
                    </button>
                    <button
                        type="button"
                        data-live-dismiss-btn
                        class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[36px] px-3 rounded-xl border border-[#7C8794] bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] text-[#11161C] text-[12.5px] font-semibold transition-colors"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        {{-- Responsive Editor Split Layout (stacked on mobile/tablet, side-by-side on lg+) --}}
        <div class="flex-1 flex flex-col lg:flex-row min-h-0 overflow-hidden">
            {{-- File Allowlist Rail --}}
            <aside aria-label="Daftar file yang diizinkan" class="shrink-0 lg:w-72 bg-[#F1F4F7] border-b lg:border-b-0 lg:border-r border-[#E2E7EE] p-3.5 sm:p-4 flex flex-col justify-between gap-3 overflow-y-auto max-h-[210px] lg:max-h-none">
                <div>
                    <span class="block text-[12px] font-semibold text-[#46505C] mb-2.5">
                        File yang Diizinkan
                    </span>
                    <div class="flex lg:flex-col gap-1.5 overflow-x-auto lg:overflow-x-visible pb-1 lg:pb-0">
                        @foreach ($allowlist as $file)
                            @php $isActive = $file === $selectedFile; @endphp
                            <a
                                href="{{ route('builder.editor.show', [$project, 'file' => $file]) }}"
                                @if ($isActive) aria-current="page" @endif
                                class="flex items-center gap-2 min-h-[44px] lg:min-h-[38px] px-3 rounded-xl text-[12.5px] font-mono transition-all shrink-0 lg:shrink {{ $isActive ? 'bg-white text-[#11161C] font-semibold shadow-active-pill border border-[#D5DCE5] ring-1 ring-[#146C43]/25' : 'text-[#38424D] hover:text-[#11161C] hover:bg-[#E4EAF0]' }}"
                            >
                                <svg class="w-3.5 h-3.5 shrink-0 {{ $isActive ? 'text-[#146C43]' : 'text-[#525D6B]' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                    <polyline points="14 2 14 8 20 8"/>
                                </svg>
                                <span class="truncate">{{ $file }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="hidden lg:block p-3.5 rounded-xl bg-[#FEF7E6] border border-[#E7C87E] text-[#7A4106] text-[12px] leading-relaxed">
                    <strong class="font-semibold">Catatan Keamanan:</strong> Hanya file tampilan dan konfigurasi dalam allowlist yang dapat diedit. File engine dan script sensitif dikunci.
                </div>
            </aside>

            {{-- Dark Jet-Ink Code Editor Area --}}
            <div class="flex-1 flex flex-col min-w-0 min-h-0 bg-[#11161C]">
                <form method="POST" action="{{ route('builder.editor.save', $project) }}" class="h-full flex flex-col min-h-0">
                    @csrf
                    <input type="hidden" name="file" value="{{ $selectedFile }}">

                    {{-- Editor Subheader --}}
                    <div class="shrink-0 px-4 sm:px-5 py-2.5 bg-[#182029] border-b border-[#26313E] flex flex-wrap items-center justify-between gap-2.5 text-[12.5px]">
                        <div class="flex items-center gap-2 font-mono min-w-0">
                            <span class="text-[#A8B5C4] shrink-0">File:</span>
                            <span class="font-semibold text-white truncate">{{ $selectedFile }}</span>
                        </div>

                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[38px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white font-semibold text-[13px] shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors shrink-0"
                        >
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                                <polyline points="17 21 17 13 7 13 7 21"/>
                                <polyline points="7 3 7 8 15 8"/>
                            </svg>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>

                    {{-- Code Textarea --}}
                    <div class="flex-1 min-h-0 p-3 sm:p-4 overflow-hidden">
                        <label for="editor-code-content" class="sr-only">Konten file {{ $selectedFile }}</label>
                        <textarea
                            id="editor-code-content"
                            name="content"
                            class="w-full h-full bg-transparent text-[#E6EDF3] font-mono text-[13px] leading-relaxed p-1 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#146C43] resize-none"
                            spellcheck="false"
                        >{{ $content }}</textarea>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
