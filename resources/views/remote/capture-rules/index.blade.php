@extends('layouts.app')

@section('title', 'Capture Rules Manager - Xoose Remote Service Manager')

@php
    $activeMenu = 'remote.capture-rules';
    $policy = $config['capture_policy'] ?? [];
    $bc = $config['browser_capture'] ?? [];
    $wc = $config['window_capture'] ?? [];
    $activeSource = $policy['active_source'] ?? 'desktop_mss';
    $browserRules = $bc['rules'] ?? [];
    $windowRules = $wc['rules'] ?? [];
    $captureLiveParams = ['scope' => $scope ?? ''];
    $captureVersionMarker = $activeRecord
        ? 'v' . $activeRecord->config_version . '-id' . $activeRecord->id . '-cnt' . $history->count() . '-' . ($activeRecord->updated_at?->timestamp ?? 0)
        : 'v0-cnt' . $history->count();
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
                    <span class="font-semibold text-[#11161C] truncate">Capture Rules Manager</span>
                </nav>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <x-live-sync-badge :compact="true" class="shrink-0" />

                @if ($managedApp)
                    <div data-live-region="remote-capture-version-desktop" class="hidden sm:flex items-center gap-2 shrink-0">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-[#F2F5F8] border border-[#E2E7EE] text-[12px] text-[#46505C]">
                            <span>Versi Aktif:</span>
                            <strong class="font-mono text-[#11161C]">{{ $activeRecord ? 'v' . $activeRecord->config_version : 'Default (v0)' }}</strong>
                        </span>
                    </div>
                @endif
            </div>
        </div>
    </header>

    {{-- Main Scrollable Studio Canvas --}}
    <div
        class="flex-1 overflow-y-auto bg-[#F5F7F9]"
        data-live-sync
        data-live-endpoint="{{ route('remote.live-sync.revision') }}"
        data-live-channel="remote.capture-rules"
        data-live-params="{{ json_encode($captureLiveParams) }}"
    >
        <div class="max-w-[1360px] mx-auto px-5 sm:px-8 py-7 space-y-6">

            {{-- Page Header --}}
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="text-[24px] sm:text-[28px] font-bold tracking-[-0.025em] text-[#11161C] leading-tight">
                        Specific Screen & Live Capture Rules
                    </h1>
                    <p class="text-[14px] text-[#46505C] mt-1.5 max-w-3xl leading-relaxed">
                        Pilih dan ubah target tangkapan layar secara live saat aplikasi dipakai pengguna tanpa build ulang EXE.
                    </p>
                </div>

                @if ($managedApp)
                    <div data-live-region="remote-capture-version-mobile" class="flex items-center gap-2 sm:hidden">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-[#E2E7EE] text-[12px] text-[#46505C]">
                            <span>Versi Aktif:</span>
                            <strong class="font-mono text-[#11161C]">{{ $activeRecord ? 'v' . $activeRecord->config_version : 'Default (v0)' }}</strong>
                        </span>
                    </div>
                @endif
            </div>

            {{-- Flash & Validation Banners --}}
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

            @if ($errors->any())
                <div role="alert" class="flex items-start gap-3 p-4 rounded-2xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] text-[13.5px]">
                    <svg class="w-5 h-5 shrink-0 mt-0.5 text-[#B5143E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="8" x2="12" y2="12"/>
                        <line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <div class="min-w-0">
                        <p class="font-semibold">Terdapat kesalahan pada data aturan capture:</p>
                        <ul class="list-disc list-inside space-y-1 mt-1.5 text-[13px]">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @if (! ($featureEnabled ?? false))
                {{-- Beta / Disabled Feature Notice --}}
                <section class="p-6 sm:p-8 rounded-2xl border border-[#E7C87E] bg-[#FFFDF5] text-[#7A4106] shadow-[0_1px_2px_rgba(17,22,28,0.03)] max-w-3xl">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#FEF7E6] border border-[#E7C87E] text-[#8A4B08] text-[11.5px] font-bold">
                            Beta · Terkunci Sementara
                        </span>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-white border border-[#E7C87E] font-mono text-[12px] text-[#7A4106]">
                            browser_capture_service
                        </span>
                    </div>

                    <h2 class="text-[19px] sm:text-[21px] font-bold text-[#11161C] mt-4 tracking-[-0.015em]">
                        Specific Screen &amp; Capture Rules Dinonaktifkan Sementara
                    </h2>
                    <p class="text-[13.5px] text-[#46505C] mt-2 leading-relaxed">
                        Fitur <strong class="text-[#11161C]">Browser Domain Capture</strong> saat ini dibatasi karena masih dalam tahap <strong class="text-[#7A4106]">Beta</strong>.
                        Seluruh <strong class="text-[#11161C]">7 layanan utama</strong> (<span class="font-mono text-[12px] text-[#11161C]">ScreenshotService MSS</span>, <span class="font-mono text-[12px] text-[#11161C]">SyncService</span>, <span class="font-mono text-[12px] text-[#11161C]">TrayService</span>, <span class="font-mono text-[12px] text-[#11161C]">UiService</span>, <span class="font-mono text-[12px] text-[#11161C]">NotificationService</span>, <span class="font-mono text-[12px] text-[#11161C]">GameService</span>, <span class="font-mono text-[12px] text-[#11161C]">CustomService</span>) serta <strong class="text-[#11161C]">App Builder</strong> tetap aktif dan berjalan 100% normal seperti sebelumnya.
                    </p>

                    <div class="mt-5 p-4 rounded-xl bg-white border border-[#E7C87E] text-[13px] text-[#46505C] space-y-2">
                        <div class="font-semibold text-[#11161C]">Cara Mengaktifkan Kembali Kapan Saja:</div>
                        <p>
                            Buka file
                            <code class="px-1.5 py-0.5 rounded bg-[#F2F5F8] border border-[#E2E7EE] font-mono text-[12px] text-[#11161C]">D:\laragon\www\xoose\.env</code>
                            lalu ubah baris berikut:
                        </p>
                        <pre class="p-3 rounded-xl bg-[#F2F5F8] border border-[#E2E7EE] text-[#11161C] font-mono text-[12.5px] overflow-x-auto">REMOTE_CAPTURE_RULES_ENABLED=true</pre>
                    </div>

                    <div class="mt-6 flex flex-wrap gap-3">
                        <a
                            href="{{ route('remote.devices.index') }}"
                            class="inline-flex items-center justify-center min-h-[44px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                        >
                            Kelola Devices &amp; 7 Layanan Utama
                        </a>
                        <a
                            href="{{ route('remote.configs.index') }}"
                            class="inline-flex items-center justify-center min-h-[44px] px-4 rounded-xl bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] border border-[#7C8794] text-[#11161C] text-[13px] font-semibold transition-colors"
                        >
                            Buka Service Config
                        </a>
                    </div>
                </section>
            @elseif (! $managedApp)
                <section class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] p-10 sm:p-12 text-center">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-[#ECF7F1] text-[#146C43] flex items-center justify-center mb-3.5" aria-hidden="true">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="14" rx="2"/>
                            <path d="M8 21h8M12 17v4"/>
                        </svg>
                    </div>
                    <h2 class="text-[16px] font-bold text-[#11161C]">Belum ada aplikasi terdaftar</h2>
                    <p class="text-[13.5px] text-[#46505C] mt-1.5 max-w-md mx-auto leading-relaxed">
                        Silakan daftarkan aplikasi terlebih dahulu di Application Manager untuk mengatur aturan tangkapan layar.
                    </p>
                    <a
                        href="{{ route('remote.apps.index') }}"
                        class="mt-5 inline-flex items-center justify-center min-h-[44px] px-5 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13.5px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                    >
                        Buka Application Manager
                    </a>
                </section>
            @else
                {{-- Scope Switcher (App Default vs Device Override) --}}
                <section aria-label="Pilih scope target capture" class="p-4 sm:p-5 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[12.5px] font-semibold text-[#46505C] mr-1">Scope Target:</span>
                        @foreach ($apps as $appOption)
                            @php $isSelectedApp = ($device === null && $managedApp->id === $appOption->id); @endphp
                            <a
                                href="{{ route('remote.capture-rules.index', ['scope' => 'app-' . $appOption->id]) }}"
                                class="inline-flex items-center min-h-[44px] sm:min-h-[38px] px-3.5 py-1.5 rounded-xl text-[12.5px] font-semibold border transition-colors {{ $isSelectedApp ? 'bg-[#146C43] text-white border-[#146C43] shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)]' : 'bg-white text-[#11161C] border-[#7C8794] hover:bg-[#F6F8FA]' }}"
                            >
                                App: {{ $appOption->name }}
                            </a>
                        @endforeach

                        @foreach ($devices as $devOption)
                            @php $isSelectedDev = ($device && $device->id === $devOption->id); @endphp
                            <a
                                href="{{ route('remote.capture-rules.index', ['scope' => 'device-' . $devOption->id]) }}"
                                class="inline-flex items-center min-h-[44px] sm:min-h-[38px] px-3.5 py-1.5 rounded-xl text-[12.5px] font-semibold border transition-colors {{ $isSelectedDev ? 'bg-[#1E4E79] text-white border-[#1E4E79] shadow-[0_2px_8px_-2px_rgba(30,78,121,0.3)]' : 'bg-white text-[#11161C] border-[#7C8794] hover:bg-[#F6F8FA]' }}"
                            >
                                Device: {{ $devOption->hostname }}
                            </a>
                        @endforeach
                    </div>

                    <div class="text-[12.5px] text-[#525D6B] shrink-0">
                        Target:
                        @if ($device)
                            <strong class="text-[#1E4E79]">Override {{ $device->hostname }} ({{ $device->device_code }})</strong>
                        @else
                            <strong class="text-[#11161C]">Default Aplikasi {{ $managedApp->name }}</strong>
                        @endif
                    </div>
                </section>

                {{-- Banner Notifikasi Pembaruan Kebijakan Capture (Proteksi Form Edit) --}}
                <div
                    data-live-update-banner="remote-capture-policy-guard"
                    role="status"
                    aria-live="polite"
                    aria-hidden="true"
                    hidden
                    class="hidden"
                >
                    <div class="rounded-2xl border border-[#A7D9BF] bg-[#ECF7F1] text-[#0D5636] px-4 py-3.5 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-[0_2px_10px_-4px_rgba(17,22,28,0.08)]">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <span class="mt-1.5 w-2 h-2 rounded-full bg-[#127448] shrink-0" aria-hidden="true"></span>
                            <p data-live-update-message class="text-[13px] font-medium leading-relaxed">
                                Kebijakan atau aturan capture telah berubah di latar belakang. Form yang sedang Anda sunting tetap aman; muat ulang bila ingin menyinkronkan form.
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                data-live-reload-btn
                                class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[36px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13px] font-semibold transition-colors"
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

                {{-- Live Mode Switcher & Runtime Policy --}}
                <section
                    data-live-region="remote-capture-policy-guard"
                    data-live-mode="notify"
                    data-live-version="{{ $captureVersionMarker }}"
                    class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden"
                >
                    <div class="px-5 sm:px-6 py-4 sm:py-5 border-b border-[#EDF1F5] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-[16px] font-bold text-[#11161C] tracking-[-0.015em]">Live Capture Target Switcher</h2>
                            <p class="text-[13px] text-[#46505C] mt-0.5 leading-relaxed">
                                Perubahan menerbitkan <code class="px-1.5 py-0.5 rounded bg-[#F2F5F8] border border-[#E2E7EE] font-mono text-[12px] text-[#11161C]">config_version</code> baru dan langsung disinkronkan oleh LoveYou Agent ke Extension atau MSS.
                            </p>
                        </div>
                        <span class="inline-flex items-center self-start sm:self-auto px-2.5 py-1 rounded-lg bg-[#F2F5F8] border border-[#E2E7EE] font-mono text-[12px] font-medium text-[#11161C] shrink-0">
                            browser_capture_service
                        </span>
                    </div>

                    <form method="POST" action="{{ route('remote.capture-rules.policy') }}" class="p-5 sm:p-6 space-y-6">
                        @csrf
                        <input type="hidden" name="scope" value="{{ $scope }}">

                        {{-- 4 Mode Pilihan Sumber Capture --}}
                        <fieldset>
                            <legend class="text-[13px] font-semibold text-[#11161C] mb-2.5">Mode Sumber Tangkapan Aktif</legend>
                            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
                                @php
                                    $sourceModes = [
                                        'browser_domain' => ['label' => 'Browser Domain', 'desc' => 'Isi tab aktif saja via Browser Extension (Chrome, Edge, Firefox)'],
                                        'application_window' => ['label' => 'Application Window', 'desc' => 'MSS khusus saat proses dan judul jendela tertentu sedang fokus'],
                                        'desktop_mss' => ['label' => 'Desktop MSS', 'desc' => 'Mode layar penuh klasik via MSS + Pillow'],
                                        'disabled' => ['label' => 'Disabled', 'desc' => 'Nonaktifkan seluruh capture sementara secara live'],
                                    ];
                                @endphp
                                @foreach ($sourceModes as $modeKey => $modeMeta)
                                    <label class="block p-4 rounded-xl border cursor-pointer transition-all border-[#E2E7EE] bg-white hover:bg-[#F6F8FA] has-[:checked]:border-[#146C43] has-[:checked]:bg-[#ECF7F1]/55 has-[:checked]:ring-1 has-[:checked]:ring-[#146C43]">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[13.5px] font-bold text-[#11161C]">{{ $modeMeta['label'] }}</span>
                                            <input
                                                type="radio"
                                                name="active_source"
                                                value="{{ $modeKey }}"
                                                @checked($activeSource === $modeKey)
                                                class="w-4 h-4 accent-[#146C43] shrink-0"
                                            >
                                        </div>
                                        <p class="text-[12px] text-[#46505C] mt-2 leading-relaxed">{{ $modeMeta['desc'] }}</p>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        {{-- Parameter Runtime --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div>
                                <label for="policy-permission-mode" class="block text-[13px] font-semibold text-[#11161C] mb-1.5">Mode Izin Extension</label>
                                <select
                                    id="policy-permission-mode"
                                    name="permission_mode"
                                    class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13px] transition-colors"
                                >
                                    <option value="local_start" @selected(($bc['permission_mode'] ?? 'local_start') === 'local_start')>Local-Start (Default · activeTab)</option>
                                    <option value="automatic_domain" @selected(($bc['permission_mode'] ?? '') === 'automatic_domain')>Automatic Domain (&lt;all_urls&gt;)</option>
                                </select>
                            </div>
                            <div>
                                <label for="policy-browser-interval" class="block text-[13px] font-semibold text-[#11161C] mb-1.5">Interval Browser (detik)</label>
                                <input
                                    id="policy-browser-interval"
                                    type="number"
                                    name="capture_interval_seconds"
                                    min="2"
                                    max="3600"
                                    value="{{ (int) ($bc['capture_interval_seconds'] ?? 10) }}"
                                    class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] font-mono transition-colors"
                                >
                            </div>
                            <div>
                                <label for="policy-window-interval" class="block text-[13px] font-semibold text-[#11161C] mb-1.5">Interval Window MSS (detik)</label>
                                <input
                                    id="policy-window-interval"
                                    type="number"
                                    name="window_interval_seconds"
                                    min="2"
                                    max="3600"
                                    value="{{ (int) ($wc['capture_interval_seconds'] ?? 10) }}"
                                    class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] font-mono transition-colors"
                                >
                            </div>
                            <div>
                                <label for="policy-image-format" class="block text-[13px] font-semibold text-[#11161C] mb-1.5">Format Gambar Utama</label>
                                <select
                                    id="policy-image-format"
                                    name="image_format"
                                    class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13px] font-mono transition-colors"
                                >
                                    <option value="webp" @selected(($bc['image_format'] ?? 'webp') === 'webp')>webp (Fallback: png)</option>
                                    <option value="png" @selected(($bc['image_format'] ?? '') === 'png')>png</option>
                                </select>
                            </div>
                        </div>

                        {{-- Opsi Privasi & Sesi --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <label class="flex items-center gap-2.5 min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#E2E7EE] bg-[#F6F8FA] hover:bg-white has-[:checked]:border-[#A7D9BF] has-[:checked]:bg-[#ECF7F1]/50 text-[13px] text-[#11161C] cursor-pointer transition-colors">
                                <input type="hidden" name="pause_when_browser_unfocused" value="0">
                                <input type="checkbox" name="pause_when_browser_unfocused" value="1" @checked($bc['pause_when_browser_unfocused'] ?? true) class="w-4 h-4 rounded border-[#7C8794] accent-[#146C43] shrink-0">
                                <span>Jeda otomatis saat browser tidak fokus</span>
                            </label>
                            <label class="flex items-center gap-2.5 min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#E2E7EE] bg-[#F6F8FA] hover:bg-white has-[:checked]:border-[#A7D9BF] has-[:checked]:bg-[#ECF7F1]/50 text-[13px] text-[#11161C] cursor-pointer transition-colors">
                                <input type="hidden" name="pause_when_tab_inactive" value="0">
                                <input type="checkbox" name="pause_when_tab_inactive" value="1" @checked($bc['pause_when_tab_inactive'] ?? true) class="w-4 h-4 rounded border-[#7C8794] accent-[#146C43] shrink-0">
                                <span>Jeda otomatis saat tab tidak aktif</span>
                            </label>
                            <label class="flex items-center gap-2.5 min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#E2E7EE] bg-[#F6F8FA] hover:bg-white has-[:checked]:border-[#A7D9BF] has-[:checked]:bg-[#ECF7F1]/50 text-[13px] text-[#11161C] cursor-pointer transition-colors">
                                <input type="hidden" name="local_session_required" value="0">
                                <input type="checkbox" name="local_session_required" value="1" @checked($bc['local_session_required'] ?? true) class="w-4 h-4 rounded border-[#7C8794] accent-[#146C43] shrink-0">
                                <span>Wajib sesi lokal pengguna</span>
                            </label>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 pt-4 border-t border-[#EDF1F5]">
                            <div class="flex-1 min-w-0">
                                <label for="policy-change-notes" class="block text-[13px] font-semibold text-[#11161C] mb-1.5">Catatan Audit (opsional)</label>
                                <input
                                    id="policy-change-notes"
                                    type="text"
                                    name="change_notes"
                                    placeholder="Contoh: Beralih ke domain ujian konstantaedu.com"
                                    class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] transition-colors"
                                >
                            </div>
                            <button
                                type="submit"
                                class="w-full sm:w-auto inline-flex items-center justify-center min-h-[44px] px-5 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13.5px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors shrink-0"
                            >
                                Terapkan Kebijakan Live
                            </button>
                        </div>
                    </form>
                </section>

                {{-- Daftar Aturan Domain Browser & Window + Panel Kanan --}}
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                    <div data-live-region="remote-capture-rules-tables" class="xl:col-span-8 space-y-6 min-w-0">
                        {{-- Tabel Browser Domain Rules --}}
                        <section class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden">
                            <div class="px-5 sm:px-6 py-4 border-b border-[#EDF1F5] flex items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-[15px] font-bold text-[#11161C]">Aturan Domain Browser ({{ count($browserRules) }})</h3>
                                    <p class="text-[12.5px] text-[#525D6B] mt-0.5">Cocok dengan seluruh path pada domain + opsi subdomain ketat.</p>
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse text-[13px]">
                                    <thead>
                                        <tr class="border-b border-[#EDF1F5] text-[11.5px] uppercase tracking-[0.04em] text-[#46505C] bg-[#F6F8FA]">
                                            <th class="px-5 py-3.5 font-semibold">Rule &amp; Domain</th>
                                            <th class="px-5 py-3.5 font-semibold">Subdomain / Skema</th>
                                            <th class="px-5 py-3.5 font-semibold">Browser</th>
                                            <th class="px-5 py-3.5 font-semibold">Status</th>
                                            <th class="px-5 py-3.5 font-semibold text-right">Aksi Live</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#EDF1F5]">
                                        @forelse ($browserRules as $rule)
                                            <tr class="hover:bg-[#F8FAFC] transition-colors">
                                                <td class="px-5 py-3.5">
                                                    <div class="font-mono font-bold text-[#11161C]">{{ $rule['domain'] ?? '-' }}</div>
                                                    <div class="font-mono text-[11.5px] text-[#525D6B] mt-0.5">{{ $rule['id'] ?? '-' }}</div>
                                                </td>
                                                <td class="px-5 py-3.5">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[11.5px] font-semibold {{ !empty($rule['include_subdomains']) ? 'bg-[#EEF4FA] text-[#1E4E79] border-[#D4E3F1]' : 'bg-[#F2F5F8] text-[#46505C] border-[#E2E7EE]' }}">
                                                        {{ !empty($rule['include_subdomains']) ? '+ Subdomains' : 'Root Only' }}
                                                    </span>
                                                    <div class="font-mono text-[11.5px] text-[#525D6B] mt-1">{{ implode(', ', $rule['schemes'] ?? ['https']) }}</div>
                                                </td>
                                                <td class="px-5 py-3.5 font-mono text-[12px] text-[#11161C]">
                                                    {{ implode(', ', $rule['browsers'] ?? []) }}
                                                </td>
                                                <td class="px-5 py-3.5">
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[11.5px] font-semibold {{ !empty($rule['enabled']) ? 'bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]' : 'bg-[#F2F5F8] text-[#46505C] border-[#D8E0E9]' }}">
                                                        <span class="w-1.5 h-1.5 rounded-full {{ !empty($rule['enabled']) ? 'bg-[#127448]' : 'bg-[#525D6B]' }}" aria-hidden="true"></span>
                                                        <span>{{ !empty($rule['enabled']) ? 'Aktif' : 'Nonaktif' }}</span>
                                                    </span>
                                                </td>
                                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                                    <div class="inline-flex items-center gap-2">
                                                        <form method="POST" action="{{ route('remote.capture-rules.rules.update', ['ruleId' => $rule['id']]) }}">
                                                            @csrf
                                                            @method('PUT')
                                                            <input type="hidden" name="scope" value="{{ $scope }}">
                                                            <input type="hidden" name="rule_type" value="browser">
                                                            <input type="hidden" name="enabled" value="{{ !empty($rule['enabled']) ? '0' : '1' }}">
                                                            <button
                                                                type="submit"
                                                                class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[34px] px-3 rounded-lg border border-[#7C8794] bg-white hover:bg-[#F6F8FA] text-[#11161C] text-[12px] font-semibold transition-colors"
                                                            >
                                                                {{ !empty($rule['enabled']) ? 'Nonaktifkan' : 'Aktifkan' }}
                                                            </button>
                                                        </form>
                                                        <form method="POST" action="{{ route('remote.capture-rules.rules.destroy', ['ruleId' => $rule['id']]) }}">
                                                            @csrf
                                                            @method('DELETE')
                                                            <input type="hidden" name="scope" value="{{ $scope }}">
                                                            <input type="hidden" name="rule_type" value="browser">
                                                            <button
                                                                type="submit"
                                                                class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[34px] px-3 rounded-lg border border-[#F2B6C6] bg-[#FFF1F4] hover:bg-[#FFE4EB] text-[#B5143E] text-[12px] font-semibold transition-colors"
                                                            >
                                                                Hapus
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="px-5 py-8 text-center text-[13px] text-[#525D6B]">
                                                    Belum ada aturan domain browser. Tambahkan aturan baru pada form di bawah (contoh: <span class="font-mono text-[#11161C]">konstantaedu.com</span>).
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        {{-- Tabel Application Window Rules --}}
                        <section class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden">
                            <div class="px-5 sm:px-6 py-4 border-b border-[#EDF1F5]">
                                <h3 class="text-[15px] font-bold text-[#11161C]">Aturan Jendela Aplikasi MSS ({{ count($windowRules) }})</h3>
                                <p class="text-[12.5px] text-[#525D6B] mt-0.5">
                                    Digunakan bila mode live disetel ke <code class="px-1.5 py-0.5 rounded bg-[#F2F5F8] border border-[#E2E7EE] font-mono text-[11.5px] text-[#11161C]">application_window</code>.
                                </p>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse text-[13px]">
                                    <thead>
                                        <tr class="border-b border-[#EDF1F5] text-[11.5px] uppercase tracking-[0.04em] text-[#46505C] bg-[#F6F8FA]">
                                            <th class="px-5 py-3.5 font-semibold">ID &amp; Proses</th>
                                            <th class="px-5 py-3.5 font-semibold">Filter Judul Jendela</th>
                                            <th class="px-5 py-3.5 font-semibold">Status</th>
                                            <th class="px-5 py-3.5 font-semibold text-right">Aksi Live</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#EDF1F5]">
                                        @forelse ($windowRules as $wRule)
                                            <tr class="hover:bg-[#F8FAFC] transition-colors">
                                                <td class="px-5 py-3.5">
                                                    <div class="font-mono font-bold text-[#11161C]">{{ $wRule['process'] ?? '-' }}</div>
                                                    <div class="font-mono text-[11.5px] text-[#525D6B] mt-0.5">{{ $wRule['id'] ?? '-' }}</div>
                                                </td>
                                                <td class="px-5 py-3.5 text-[#46505C]">
                                                    {{ ($wRule['window_title_contains'] ?? '') !== '' ? $wRule['window_title_contains'] : '(Semua judul jendela proses ini)' }}
                                                </td>
                                                <td class="px-5 py-3.5">
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[11.5px] font-semibold {{ !empty($wRule['enabled']) ? 'bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]' : 'bg-[#F2F5F8] text-[#46505C] border-[#D8E0E9]' }}">
                                                        <span class="w-1.5 h-1.5 rounded-full {{ !empty($wRule['enabled']) ? 'bg-[#127448]' : 'bg-[#525D6B]' }}" aria-hidden="true"></span>
                                                        <span>{{ !empty($wRule['enabled']) ? 'Aktif' : 'Nonaktif' }}</span>
                                                    </span>
                                                </td>
                                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                                    <div class="inline-flex items-center gap-2">
                                                        <form method="POST" action="{{ route('remote.capture-rules.rules.update', ['ruleId' => $wRule['id']]) }}">
                                                            @csrf
                                                            @method('PUT')
                                                            <input type="hidden" name="scope" value="{{ $scope }}">
                                                            <input type="hidden" name="rule_type" value="window">
                                                            <input type="hidden" name="enabled" value="{{ !empty($wRule['enabled']) ? '0' : '1' }}">
                                                            <button
                                                                type="submit"
                                                                class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[34px] px-3 rounded-lg border border-[#7C8794] bg-white hover:bg-[#F6F8FA] text-[#11161C] text-[12px] font-semibold transition-colors"
                                                            >
                                                                {{ !empty($wRule['enabled']) ? 'Nonaktifkan' : 'Aktifkan' }}
                                                            </button>
                                                        </form>
                                                        <form method="POST" action="{{ route('remote.capture-rules.rules.destroy', ['ruleId' => $wRule['id']]) }}">
                                                            @csrf
                                                            @method('DELETE')
                                                            <input type="hidden" name="scope" value="{{ $scope }}">
                                                            <input type="hidden" name="rule_type" value="window">
                                                            <button
                                                                type="submit"
                                                                class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[34px] px-3 rounded-lg border border-[#F2B6C6] bg-[#FFF1F4] hover:bg-[#FFE4EB] text-[#B5143E] text-[12px] font-semibold transition-colors"
                                                            >
                                                                Hapus
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="px-5 py-7 text-center text-[13px] text-[#525D6B]">
                                                    Belum ada aturan jendela aplikasi MSS. Tambahkan aturan pada form di bawah bila diperlukan.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>

                    {{-- Panel Kanan: Status Extension/Izin/Agent & Riwayat Versi + Rollback --}}
                    <aside class="xl:col-span-4 space-y-6 min-w-0">
                        {{-- Status Live Extension, Izin & Agent --}}
                        <section data-live-region="remote-capture-device-status" class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden">
                            <div class="px-5 py-4 border-b border-[#EDF1F5]">
                                <h3 class="text-[15px] font-bold text-[#11161C]">Status Live Extension &amp; Agent</h3>
                            </div>
                            <div class="p-5 space-y-3">
                                @forelse ($deviceStatuses as $st)
                                    <div data-live-item="capture-dev-{{ $st['device']->id }}" class="p-4 rounded-xl border border-[#E2E7EE] bg-[#F6F8FA] text-[12.5px] space-y-2">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-bold text-[#11161C]">{{ $st['device']->hostname }}</span>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[11px] font-semibold {{ $st['extension_connected'] ? 'bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]' : 'bg-[#F2F5F8] text-[#46505C] border-[#D8E0E9]' }}">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $st['extension_connected'] ? 'bg-[#127448]' : 'bg-[#525D6B]' }}" aria-hidden="true"></span>
                                                <span>{{ $st['extension_connected'] ? 'Extension Terhubung' : 'Extension Offline' }}</span>
                                            </span>
                                        </div>
                                        <div class="flex justify-between gap-2 text-[12px]">
                                            <span class="text-[#525D6B]">Agent / Config</span>
                                            <span class="font-mono text-[#11161C]">{{ $st['device']->status }} · v{{ $st['active_config_version'] }}</span>
                                        </div>
                                        <div class="flex justify-between gap-2 text-[12px]">
                                            <span class="text-[#525D6B]">Mode / Izin</span>
                                            <span class="font-mono text-[#11161C] text-right">{{ $st['permission_mode'] }} ({{ $st['has_host_permission'] ? '<all_urls>' : 'activeTab' }})</span>
                                        </div>
                                        <div class="flex justify-between gap-2 text-[12px]">
                                            <span class="text-[#525D6B]">Domain / Sesi</span>
                                            <span class="font-mono text-[#11161C] truncate max-w-[180px]">{{ $st['matched_domain'] ?? '-' }} ({{ $st['local_session_state'] }})</span>
                                        </div>
                                        <div class="flex justify-between gap-2 text-[12px]">
                                            <span class="text-[#525D6B]">Browser / Capture</span>
                                            <span class="font-mono text-[#11161C]">{{ !empty($st['connected_browsers']) ? implode(',', $st['connected_browsers']) : '-' }} · {{ $st['total_captured'] }}x</span>
                                        </div>
                                        @if ($st['last_error'])
                                            <div class="text-[12px] text-[#B5143E] bg-[#FFF1F4] border border-[#F2B6C6] rounded-lg px-2.5 py-1.5 mt-1">
                                                {{ $st['last_error'] }}
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <div class="p-5 text-center text-[13px] text-[#525D6B] border border-dashed border-[#7C8794] bg-[#F6F8FA] rounded-xl">
                                        Belum ada perangkat terdaftar untuk aplikasi ini.
                                    </div>
                                @endforelse
                            </div>
                        </section>

                        {{-- Riwayat Versi & Rollback --}}
                        <section data-live-region="remote-capture-history" class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden">
                            <div class="px-5 py-4 border-b border-[#EDF1F5]">
                                <h3 class="text-[15px] font-bold text-[#11161C]">Riwayat Versi &amp; Rollback</h3>
                            </div>
                            <div class="p-5 space-y-3 max-h-96 overflow-y-auto">
                                @forelse ($history as $ver)
                                    <div data-live-item="capture-ver-{{ $ver->config_version }}" class="p-3.5 rounded-xl border {{ $ver->is_active ? 'border-[#A7D9BF] bg-[#ECF7F1]/45' : 'border-[#E2E7EE] bg-[#F6F8FA]' }} text-[12.5px]">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <span class="font-mono font-bold text-[#11161C]">v{{ $ver->config_version }}</span>
                                                @if ($ver->is_active)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] text-[10.5px] font-bold">AKTIF</span>
                                                @endif
                                            </div>
                                            @if (! $ver->is_active)
                                                <form method="POST" action="{{ route('remote.capture-rules.rollback', ['version' => $ver->config_version]) }}">
                                                    @csrf
                                                    <input type="hidden" name="scope" value="{{ $scope }}">
                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[32px] px-3 rounded-lg border border-[#E7C87E] bg-[#FEF7E6] hover:bg-[#FCEEC8] text-[#7A4106] text-[11.5px] font-semibold transition-colors"
                                                    >
                                                        Rollback
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                        <p class="text-[12.5px] text-[#46505C] mt-1.5">{{ $ver->change_notes ?: 'Pembaruan konfigurasi capture' }}</p>
                                        <div class="text-[11.5px] text-[#525D6B] mt-1">
                                            Mode: <span class="font-mono text-[#11161C]">{{ $ver->config_json['capture_policy']['active_source'] ?? '-' }}</span> · {{ $ver->created_at?->diffForHumans() }}
                                        </div>
                                    </div>
                                @empty
                                    <div class="p-5 text-center text-[13px] text-[#525D6B] border border-dashed border-[#7C8794] bg-[#F6F8FA] rounded-xl">
                                        Belum ada riwayat versi capture rules. Simpan perubahan untuk menerbitkan v1.
                                    </div>
                                @endforelse
                            </div>
                        </section>
                    </aside>
                </div>

                {{-- Form Tambah Aturan Domain & Window --}}
                @include('remote.capture-rules._form')
            @endif
        </div>
    </div>
@endsection
