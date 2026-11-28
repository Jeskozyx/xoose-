@extends('layouts.app')

@section('title', 'Releases & Updates - Xoose Remote Service Manager')

@php
    $activeMenu = 'remote.releases';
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
                    <span class="text-[#11161C] font-semibold truncate">Releases & Updates</span>
                </nav>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <x-live-sync-badge :compact="true" class="shrink-0" />

                @if ($selectedAppId)
                    <a
                        href="{{ route('remote.releases.index') }}"
                        class="hidden sm:inline-flex items-center justify-center min-h-[38px] px-3 rounded-xl text-[12.5px] font-semibold text-[#146C43] hover:bg-[#ECF7F1] transition-colors shrink-0"
                    >
                        Tampilkan Semua Aplikasi
                    </a>
                @endif
            </div>
        </div>
    </header>

    {{-- Scrollable Emerald Studio Canvas --}}
    <div
        class="flex-1 overflow-y-auto bg-[#F5F7F9]"
        data-live-sync
        data-live-endpoint="{{ route('remote.live-sync.revision') }}"
        data-live-channel="remote.releases"
    >
        <div class="max-w-[1360px] mx-auto px-5 sm:px-8 py-7 space-y-6">

            {{-- Page Header --}}
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-6 border-b border-[#E2E7EE]">
                <div class="min-w-0">
                    <p class="text-[12.5px] font-semibold text-[#146C43]">Distribusi Versi &amp; Integritas</p>
                    <h1 class="text-[24px] sm:text-[28px] font-bold tracking-[-0.025em] text-[#11161C] leading-tight mt-0.5">
                        Releases & Signed Updates
                    </h1>
                    <p class="text-[13.5px] text-[#46505C] mt-1 max-w-2xl leading-relaxed">
                        Kelola paket versi aplikasi baru lengkap dengan checksum SHA-256 dan tanda tangan digital HMAC-SHA256.
                    </p>
                </div>

                <a
                    href="{{ route('remote.apps.index') }}"
                    class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[40px] px-4 rounded-xl bg-white border border-[#7C8794] text-[13px] font-semibold text-[#11161C] hover:bg-[#F6F8FA] active:bg-[#E8EDF2] transition-colors self-start md:self-end shrink-0"
                >
                    Kelola Aplikasi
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

            @if ($errors->any())
                <div role="alert" class="rounded-2xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] p-4 sm:px-5 text-[13.5px]">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-5 h-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        <div class="min-w-0">
                            <p class="font-semibold text-[#8F0F32]">Gagal menerbitkan release. Periksa input berikut:</p>
                            <ul class="mt-1 list-disc list-inside space-y-0.5 text-[13px]">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Form Terbitkan Release Baru --}}
            <section class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden" aria-labelledby="publish-release-heading">
                <div class="px-5 sm:px-6 py-4 border-b border-[#EDF1F5] bg-[#F6F8FA]">
                    <h2 id="publish-release-heading" class="text-[15px] font-bold text-[#11161C]">
                        Terbitkan Paket Release Baru (Auto-Sign HMAC-SHA256)
                    </h2>
                    <p class="text-[12.5px] text-[#525D6B] mt-0.5">
                        Tanda tangan digital HMAC-SHA256 dibuat otomatis dari checksum SHA-256 paket untuk mencegah pemalsuan biner pada perangkat target.
                    </p>
                </div>

                <form method="POST" action="{{ route('remote.releases.store') }}" class="p-5 sm:p-6">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4">
                        <div class="lg:col-span-3">
                            <label for="release-app-id" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                                Aplikasi Target <span class="text-[#B5143E]" aria-hidden="true">*</span>
                            </label>
                            <select
                                id="release-app-id"
                                name="managed_app_id"
                                required
                                class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] transition-colors"
                            >
                                @forelse ($apps as $app)
                                    <option value="{{ $app->id }}" @selected((string) old('managed_app_id', $selectedAppId) === (string) $app->id)>
                                        {{ $app->name }} ({{ $app->slug }})
                                    </option>
                                @empty
                                    <option value="" disabled selected>Belum ada aplikasi terdaftar</option>
                                @endforelse
                            </select>
                            @error('managed_app_id')
                                <p class="mt-1 text-[12px] text-[#B5143E]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <label for="release-version" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                                Versi Semantik <span class="text-[#B5143E]" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="release-version"
                                type="text"
                                name="version"
                                value="{{ old('version') }}"
                                required
                                placeholder="1.1.0"
                                class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] font-mono transition-colors"
                            >
                            @error('version')
                                <p class="mt-1 text-[12px] text-[#B5143E]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-4">
                            <label for="release-artifact-path" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                                Path Artefak Build <span class="text-[#B5143E]" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="release-artifact-path"
                                type="text"
                                name="artifact_path"
                                value="{{ old('artifact_path') }}"
                                required
                                placeholder="builds/loveyou/1.1.0/LoveYou.exe"
                                class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] font-mono transition-colors"
                            >
                            @error('artifact_path')
                                <p class="mt-1 text-[12px] text-[#B5143E]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-3">
                            <label for="release-artifact-url" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                                URL Unduhan <span class="font-normal text-[#525D6B]">(opsional)</span>
                            </label>
                            <input
                                id="release-artifact-url"
                                type="text"
                                name="artifact_url"
                                value="{{ old('artifact_url') }}"
                                placeholder="https://..."
                                class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] transition-colors"
                            >
                            @error('artifact_url')
                                <p class="mt-1 text-[12px] text-[#B5143E]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-6">
                            <label for="release-sha256" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                                SHA-256 Checksum (64 hex) <span class="text-[#B5143E]" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="release-sha256"
                                type="text"
                                name="sha256_checksum"
                                value="{{ old('sha256_checksum') }}"
                                required
                                minlength="64"
                                maxlength="64"
                                placeholder="64 karakter hex SHA-256 paket"
                                class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13px] font-mono transition-colors"
                            >
                            @error('sha256_checksum')
                                <p class="mt-1 text-[12px] text-[#B5143E]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-4">
                            <label for="release-notes" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                                Release Notes
                            </label>
                            <input
                                id="release-notes"
                                type="text"
                                name="release_notes"
                                value="{{ old('release_notes') }}"
                                placeholder="Ringkasan perubahan pada versi ini"
                                class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] transition-colors"
                            >
                            @error('release_notes')
                                <p class="mt-1 text-[12px] text-[#B5143E]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-2 flex items-end">
                            <input type="hidden" name="is_active" value="1">
                            <button
                                type="submit"
                                @disabled($apps->isEmpty())
                                class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13.5px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors disabled:opacity-45 disabled:cursor-not-allowed"
                            >
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                    <path d="M12 5v14M5 12h14"/>
                                </svg>
                                <span>Publish</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            {{-- Tabel Daftar Releases --}}
            <section class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden" aria-label="Daftar paket release" data-live-region="remote-releases-list">
                <div class="px-5 sm:px-6 py-3.5 border-b border-[#EDF1F5] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-[15px] font-bold text-[#11161C]">Riwayat Release</h2>
                        <span class="inline-flex items-center justify-center min-w-[24px] h-[22px] px-2 rounded-md bg-[#E8EDF2] text-[#11161C] text-[11.5px] font-semibold tabular-nums">
                            {{ $releases->count() }}
                        </span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-[#EDF1F5] bg-[#F6F8FA] text-[12px] font-semibold text-[#46505C]">
                                <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Aplikasi &amp; Versi</th>
                                <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Status</th>
                                <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Integritas (SHA-256 &amp; Signature)</th>
                                <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Artefak &amp; Catatan</th>
                                <th scope="col" class="px-5 py-3.5 whitespace-nowrap text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EDF1F5] text-[13px]">
                            @forelse ($releases as $rel)
                                <tr data-live-item="release-{{ $rel->id }}" class="hover:bg-[#F8FAFC] transition-colors">
                                    <td class="px-5 py-4 align-middle whitespace-nowrap">
                                        <div class="font-bold text-[#11161C]">{{ $rel->managedApp?->name ?? '-' }}</div>
                                        <span class="inline-flex mt-1 px-2 py-0.5 rounded-md bg-[#EEF4FA] text-[#1E4E79] border border-[#D4E3F1] font-mono text-[12px] font-semibold">
                                            v{{ $rel->version }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 align-middle whitespace-nowrap">
                                        <x-remote-status-badge :status="$rel->is_active ? 'Active' : 'Inactive'" />
                                    </td>
                                    <td class="px-5 py-4 align-middle font-mono text-[12px] text-[#46505C] whitespace-nowrap">
                                        <div title="{{ $rel->sha256_checksum }}">SHA256: {{ substr($rel->sha256_checksum, 0, 20) }}...</div>
                                        @if ($rel->signature)
                                            <div class="mt-1 inline-flex items-center gap-1.5 text-[#0D5636]" title="{{ $rel->signature }}">
                                                <svg class="w-3.5 h-3.5 shrink-0 text-[#146C43]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <polyline points="20 6 9 17 4 12"/>
                                                </svg>
                                                <span>HMAC: {{ substr($rel->signature, 0, 20) }}...</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 align-middle max-w-sm">
                                        <div class="font-mono text-[12.5px] text-[#11161C] truncate" title="{{ $rel->artifact_path }}">{{ $rel->artifact_path }}</div>
                                        @if ($rel->release_notes)
                                            <div class="text-[12.5px] text-[#525D6B] mt-1 leading-relaxed">{{ $rel->release_notes }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 align-middle text-right whitespace-nowrap">
                                        @if (! $rel->is_active)
                                            <form method="POST" action="{{ route('remote.releases.activate', $rel) }}" class="inline-flex">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[36px] px-3.5 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[12.5px] font-semibold transition-colors"
                                                >
                                                    Aktifkan
                                                </button>
                                            </form>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] text-[12px] font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#127448]" aria-hidden="true"></span>
                                                <span>Versi Aktif</span>
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center">
                                        <p class="text-[15px] font-semibold text-[#11161C]">Belum ada release terdaftar.</p>
                                        <p class="text-[13px] text-[#525D6B] mt-1">
                                            Lengkapi formulir di atas untuk menerbitkan paket versi bertanda tangan pertama Anda.
                                        </p>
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
