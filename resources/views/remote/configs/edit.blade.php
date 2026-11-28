@extends('layouts.app')

@section('title', 'Service Configuration - Xoose Remote Service Manager')

@php
    $activeMenu = 'remote.configs';
    $editorState = $editorState ?? [];
    $effectiveAppVersion = $editorState['app_version'] ?? ($device?->app_version ?: ($managedApp?->current_version ?: '1.0.0'));
    $builderProject = $editorState['builder_project'] ?? null;
    $appActiveConfig = $editorState['app_active_config'] ?? null;
    $sourceType = $editorState['source_type'] ?? 'schema_default';
    $sourceLabel = $editorState['source_label'] ?? ($activeConfig ? 'v' . $activeConfig->config_version : 'Default Skema (App v' . $effectiveAppVersion . ')');
    $hasBuilderBaseline = (bool) ($editorState['has_builder_baseline'] ?? false);
    $inheritedValues = $editorState['inherited_values'] ?? $currentValues;
    $canRestartUi = $device !== null ? ! $device->isRevoked() : $devices->isNotEmpty();
    $liveSyncReady = (bool) ($managedApp && $serviceDefinition && ! empty($scope));
    $configVersionMarker = $activeConfig
        ? 'v' . $activeConfig->config_version . '-id' . $activeConfig->id . '-cnt' . $history->count() . '-' . ($activeConfig->updated_at?->timestamp ?? 0)
        : 'v0-cnt' . $history->count() . '-' . ($appActiveConfig ? 'app-v' . $appActiveConfig->config_version : 'baseline');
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
                    <span class="font-semibold text-[#11161C] truncate">Service Configuration</span>
                </nav>
            </div>

            @if ($liveSyncReady)
                <div class="flex items-center gap-2 shrink-0">
                    <x-live-sync-badge :compact="true" class="shrink-0" />

                    <div class="hidden sm:flex items-center gap-2 text-[12px] font-mono shrink-0">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#F2F5F8] border border-[#E2E7EE] text-[#11161C]">
                            <span class="text-[#525D6B] font-sans font-medium">App</span>
                            <span class="font-semibold">v{{ $effectiveAppVersion }}</span>
                        </span>
                    </div>
                </div>
            @endif
        </div>
    </header>

    {{-- Main Scrollable Studio Canvas --}}
    <div
        class="flex-1 overflow-y-auto bg-[#F5F7F9]"
        @if ($liveSyncReady)
            data-live-sync
            data-live-endpoint="{{ route('remote.live-sync.revision') }}"
            data-live-channel="remote.configs"
            data-live-params="{{ json_encode(['scope' => $scope, 'service' => $serviceDefinition->service_key]) }}"
        @endif
    >
        <div class="max-w-[1360px] mx-auto px-5 sm:px-8 py-7 space-y-6">

            {{-- Page Header --}}
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="text-[24px] sm:text-[28px] font-bold tracking-[-0.025em] text-[#11161C] leading-tight">
                        Service Configuration (Runtime)
                    </h1>
                    <p class="text-[14px] text-[#46505C] mt-1.5 max-w-3xl leading-relaxed">
                        Ubah konfigurasi runtime layanan tanpa build ulang EXE, tervalidasi skema JSON dengan dukungan versi dan rollback.
                    </p>
                </div>

                @if ($device)
                    <a
                        href="{{ route('remote.services.index', $device) }}"
                        class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-xl border border-[#7C8794] bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] text-[13px] font-semibold text-[#11161C] transition-colors shrink-0 self-start md:self-auto"
                    >
                        <svg class="w-4 h-4 text-[#146C43] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2" y="3" width="20" height="14" rx="2.5"/>
                            <line x1="8" y1="21" x2="16" y2="21"/>
                            <line x1="12" y1="17" x2="12" y2="21"/>
                        </svg>
                        <span>Buka Service Manager ({{ $device->hostname }})</span>
                    </a>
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
                        <p class="font-semibold">Periksa kembali konfigurasi yang dimasukkan:</p>
                        <ul class="list-disc list-inside space-y-1 mt-1.5 text-[13px]">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @if (! $managedApp || ! $serviceDefinition)
                <section class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] p-10 sm:p-12 text-center">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-[#ECF7F1] text-[#146C43] flex items-center justify-center mb-3.5" aria-hidden="true">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                        </svg>
                    </div>
                    <h2 class="text-[16px] font-bold text-[#11161C]">Belum ada aplikasi untuk dikonfigurasi</h2>
                    <p class="text-[13.5px] text-[#46505C] mt-1.5 max-w-md mx-auto leading-relaxed">
                        Silakan daftarkan aplikasi terlebih dahulu di Application Manager sebelum mengatur konfigurasi runtime layanan.
                    </p>
                    <a
                        href="{{ route('remote.apps.index') }}"
                        class="mt-5 inline-flex items-center justify-center min-h-[44px] px-5 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13.5px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                    >
                        Buka Application Manager
                    </a>
                </section>
            @else
                {{-- Scope & Active Version Bar --}}
                <section aria-label="Pilih scope konfigurasi" class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] p-4 sm:p-5">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[12.5px] font-semibold text-[#46505C] mr-1">Scope:</span>
                            @foreach ($apps as $appOption)
                                @php $isSelectedApp = ($device === null && $managedApp->id === $appOption->id); @endphp
                                <a
                                    href="{{ route('remote.configs.edit', ['scope' => 'app-' . $appOption->id, 'service' => $serviceDefinition->service_key]) }}"
                                    class="inline-flex items-center gap-2 min-h-[44px] sm:min-h-[38px] px-3.5 py-1.5 rounded-xl text-[12.5px] font-semibold border transition-colors {{ $isSelectedApp ? 'bg-[#146C43] text-white border-[#146C43] shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)]' : 'bg-white text-[#11161C] border-[#7C8794] hover:bg-[#F6F8FA]' }}"
                                >
                                    <span>App: {{ $appOption->name }}</span>
                                    <span class="font-mono text-[11px] {{ $isSelectedApp ? 'text-[#E4F5EC]' : 'text-[#525D6B]' }}">v{{ $appOption->current_version ?: '1.0.0' }}</span>
                                </a>
                            @endforeach

                            @foreach ($devices as $devOption)
                                @php
                                    $isSelectedDev = ($device && $device->id === $devOption->id);
                                    $devVersion = $devOption->app_version ?: ($managedApp->current_version ?: '1.0.0');
                                @endphp
                                <a
                                    href="{{ route('remote.configs.edit', ['scope' => 'device-' . $devOption->id, 'service' => $serviceDefinition->service_key]) }}"
                                    class="inline-flex items-center gap-2 min-h-[44px] sm:min-h-[38px] px-3.5 py-1.5 rounded-xl text-[12.5px] font-semibold border transition-colors {{ $isSelectedDev ? 'bg-[#1E4E79] text-white border-[#1E4E79] shadow-[0_2px_8px_-2px_rgba(30,78,121,0.3)]' : 'bg-white text-[#11161C] border-[#7C8794] hover:bg-[#F6F8FA]' }}"
                                >
                                    <span>Device: {{ $devOption->hostname }}</span>
                                    <span class="font-mono text-[11px] {{ $isSelectedDev ? 'text-[#E6F0FA]' : 'text-[#525D6B]' }}">v{{ $devVersion }}</span>
                                </a>
                            @endforeach
                        </div>

                        <div data-live-region="remote-config-active-meta" class="flex flex-wrap items-center gap-2 text-[12px] shrink-0">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#F2F5F8] border border-[#E2E7EE] text-[#46505C]">
                                <span>Versi App:</span>
                                <strong class="font-mono text-[#11161C]">v{{ $effectiveAppVersion }}</strong>
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636]">
                                <span>Aktif:</span>
                                <strong class="font-mono">{{ $sourceLabel }}</strong>
                            </span>
                        </div>
                    </div>
                </section>

                {{-- Service Tabs --}}
                <nav aria-label="Pilih layanan" class="flex flex-wrap gap-2">
                    @foreach ($definitions as $def)
                        @php $isActiveDef = ($def->service_key === $serviceDefinition->service_key); @endphp
                        <a
                            href="{{ route('remote.configs.edit', ['scope' => $scope, 'service' => $def->service_key]) }}"
                            aria-current="{{ $isActiveDef ? 'page' : 'false' }}"
                            class="inline-flex items-center min-h-[44px] sm:min-h-[38px] px-3.5 py-1.5 rounded-xl text-[13px] font-semibold border transition-colors {{ $isActiveDef ? 'bg-[#ECF7F1] text-[#0D5636] border-[#146C43] shadow-[0_1px_2px_rgba(17,22,28,0.04)]' : 'bg-white text-[#46505C] border-[#E2E7EE] hover:border-[#7C8794] hover:text-[#11161C] hover:bg-[#F6F8FA]' }}"
                        >
                            {{ $def->display_name }}
                        </a>
                    @endforeach
                </nav>

                {{-- Banner Notifikasi Pembaruan Konfigurasi (Proteksi Form Edit) --}}
                <div
                    data-live-update-banner="remote-config-form-guard"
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
                                Versi konfigurasi baru telah diterbitkan di latar belakang. Suntingan form Anda tetap aman; muat ulang bila ingin mengambil nilai terbaru.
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

                {{-- Main Split Workspace: Config Form (7) + Version History (5) --}}
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                    {{-- Form Editor Konfigurasi Runtime --}}
                    <section
                        data-live-region="remote-config-form-guard"
                        data-live-mode="notify"
                        data-live-version="{{ $configVersionMarker }}"
                        class="xl:col-span-7 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden"
                    >
                        <div class="px-5 sm:px-6 py-4 sm:py-5 border-b border-[#EDF1F5] flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="text-[17px] font-bold text-[#11161C] tracking-[-0.015em]">
                                    {{ $serviceDefinition->display_name }}
                                </h2>
                                @if (! empty($serviceDefinition->description))
                                    <p class="text-[13px] text-[#46505C] mt-1 leading-relaxed">{{ $serviceDefinition->description }}</p>
                                @endif
                                <p class="text-[12.5px] text-[#525D6B] mt-1.5">
                                    Target:
                                    @if ($device)
                                        <strong class="text-[#1E4E79]">Override Perangkat {{ $device->hostname }} ({{ $device->device_code }})</strong>
                                        <span class="font-mono text-[#525D6B] ml-1">· App v{{ $effectiveAppVersion }}</span>
                                    @else
                                        <strong class="text-[#11161C]">Default Aplikasi {{ $managedApp->name }}</strong>
                                        <span class="font-mono text-[#525D6B] ml-1">· v{{ $effectiveAppVersion }}</span>
                                    @endif
                                </p>
                            </div>
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#F2F5F8] border border-[#E2E7EE] font-mono text-[12px] font-medium text-[#11161C] shrink-0">
                                {{ $serviceDefinition->service_key }}
                            </span>
                        </div>

                        <div class="p-5 sm:p-6">
                            {{-- Banner Pewarisan Baseline dari App Builder / App Config --}}
                            @if ($sourceType === 'app_builder' && $builderProject)
                                <div class="mb-5 px-4 py-3 rounded-xl bg-[#EEF4FA] border border-[#D4E3F1] text-[13px] text-[#1E4E79] leading-relaxed">
                                    <span class="font-semibold">Disinkronkan dari App Builder:</span>
                                    Nilai awal form mengikuti konfigurasi proyek <strong>{{ $builderProject->name }}</strong> (<span class="font-mono">App v{{ $effectiveAppVersion }}</span>). Simpan untuk menerbitkan pembaruan runtime baru.
                                </div>
                            @elseif ($device && $sourceType === 'app_config' && $appActiveConfig)
                                <div class="mb-5 px-4 py-3 rounded-xl bg-[#ECF7F1] border border-[#A7D9BF] text-[13px] text-[#0D5636] leading-relaxed">
                                    <span class="font-semibold">Mewarisi App Config v{{ $appActiveConfig->config_version }}:</span>
                                    Perangkat ini belum memiliki override khusus dan saat ini memakai konfigurasi aktif aplikasi <strong>{{ $managedApp->name }}</strong> (<span class="font-mono">v{{ $effectiveAppVersion }}</span>).
                                </div>
                            @endif

                            <form
                                id="service-config-form"
                                method="POST"
                                action="{{ route('remote.configs.update', ['scope' => $scope, 'service' => $serviceDefinition->service_key]) }}"
                                class="space-y-5"
                            >
                                @csrf
                                @method('PUT')

                                @php
                                    $props = $serviceDefinition->configuration_schema['properties'] ?? [];
                                @endphp

                                @foreach ($props as $fieldKey => $rule)
                                    @php
                                        $fieldType = $rule['type'] ?? 'string';
                                        $val = old("config.{$fieldKey}", $currentValues[$fieldKey] ?? ($rule['default'] ?? ''));
                                        $inputId = 'cfg-field-' . \Illuminate\Support\Str::slug($fieldKey, '-');
                                        $humanLabel = \Illuminate\Support\Str::of($fieldKey)->replace('_', ' ')->title();
                                        $hints = [];
                                        if (isset($rule['minimum']) && isset($rule['maximum'])) {
                                            $hints[] = "Rentang {$rule['minimum']} sampai {$rule['maximum']}";
                                        } elseif (isset($rule['minimum'])) {
                                            $hints[] = "Minimal {$rule['minimum']}";
                                        } elseif (isset($rule['maximum'])) {
                                            $hints[] = "Maksimal {$rule['maximum']}";
                                        }
                                        if (array_key_exists('default', $rule) && ! is_array($rule['default'])) {
                                            $defaultText = is_bool($rule['default']) ? ($rule['default'] ? 'Aktif' : 'Nonaktif') : (string) $rule['default'];
                                            if ($defaultText !== '') {
                                                $hints[] = "Default: {$defaultText}";
                                            }
                                        }
                                    @endphp

                                    <div>
                                        <div class="flex flex-wrap items-center justify-between gap-1.5 mb-1.5">
                                            <label for="{{ $inputId }}" class="text-[13px] font-semibold text-[#11161C]">
                                                {{ $humanLabel }}
                                            </label>
                                            <span class="inline-flex items-center gap-1.5 text-[11.5px] font-mono text-[#525D6B]">
                                                <code class="px-1.5 py-0.5 rounded bg-[#F2F5F8] border border-[#E2E7EE] text-[#11161C]">{{ $fieldKey }}</code>
                                                <span>({{ $fieldType }})</span>
                                            </span>
                                        </div>

                                        @if ($fieldType === 'boolean')
                                            <label
                                                for="{{ $inputId }}"
                                                class="flex items-center justify-between gap-3 min-h-[46px] px-4 py-2.5 rounded-xl border border-[#7C8794] bg-[#F6F8FA] hover:bg-white has-[:checked]:border-[#146C43] has-[:checked]:bg-[#ECF7F1]/55 cursor-pointer transition-colors"
                                            >
                                                <span class="text-[13.5px] font-medium text-[#11161C]">Aktifkan {{ $fieldKey }}</span>
                                                <span class="inline-flex items-center">
                                                    <input type="hidden" name="config[{{ $fieldKey }}]" value="0">
                                                    <input
                                                        id="{{ $inputId }}"
                                                        type="checkbox"
                                                        name="config[{{ $fieldKey }}]"
                                                        value="1"
                                                        @checked((bool) $val)
                                                        class="w-4 h-4 rounded border-[#7C8794] accent-[#146C43]"
                                                    >
                                                </span>
                                            </label>
                                        @elseif (! empty($rule['enum']))
                                            <select
                                                id="{{ $inputId }}"
                                                name="config[{{ $fieldKey }}]"
                                                class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] transition-colors"
                                            >
                                                @foreach ($rule['enum'] as $opt)
                                                    <option value="{{ $opt }}" @selected((string) $val === (string) $opt)>{{ $opt }}</option>
                                                @endforeach
                                            </select>
                                        @elseif ($fieldType === 'integer' || $fieldType === 'number')
                                            <input
                                                id="{{ $inputId }}"
                                                type="number"
                                                name="config[{{ $fieldKey }}]"
                                                value="{{ $val }}"
                                                step="{{ $fieldType === 'number' ? '0.1' : '1' }}"
                                                @if(isset($rule['minimum'])) min="{{ $rule['minimum'] }}" @endif
                                                @if(isset($rule['maximum'])) max="{{ $rule['maximum'] }}" @endif
                                                class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] font-mono transition-colors"
                                            >
                                        @elseif ($fieldType === 'object')
                                            <textarea
                                                id="{{ $inputId }}"
                                                name="config[{{ $fieldKey }}]"
                                                rows="4"
                                                class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[96px] px-3.5 py-2.5 text-[12.5px] font-mono leading-relaxed transition-colors"
                                            >{{ is_array($val) ? json_encode($val, JSON_PRETTY_PRINT) : ($val ?: '{}') }}</textarea>
                                        @else
                                            <input
                                                id="{{ $inputId }}"
                                                type="text"
                                                name="config[{{ $fieldKey }}]"
                                                value="{{ $val }}"
                                                class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] transition-colors"
                                            >
                                        @endif

                                        @if (! empty($hints))
                                            <p class="mt-1.5 text-[12px] text-[#525D6B]">{{ implode(' · ', $hints) }}</p>
                                        @endif
                                    </div>
                                @endforeach

                                <div class="pt-5 border-t border-[#EDF1F5]">
                                    <label for="cfg-change-notes" class="block text-[13px] font-semibold text-[#11161C] mb-1.5">
                                        Catatan Perubahan (Audit)
                                    </label>
                                    <input
                                        id="cfg-change-notes"
                                        type="text"
                                        name="change_notes"
                                        value="{{ old('change_notes') }}"
                                        placeholder="Contoh: Ubah interval screenshot menjadi 10 detik"
                                        class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] transition-colors"
                                    >
                                    <p class="mt-1.5 text-[12px] text-[#525D6B]">
                                        Opsional. Disimpan di log audit dan riwayat versi untuk mempermudah pelacakan perubahan.
                                    </p>
                                </div>
                            </form>

                            {{-- Action Bar: Restart UI Service di samping Simpan & Terbitkan Versi Baru --}}
                            <div class="mt-6 pt-5 border-t border-[#EDF1F5] flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-3">
                                <form method="POST" action="{{ route('remote.configs.restart-ui', ['scope' => $scope]) }}" class="w-full sm:w-auto inline-flex">
                                    @csrf
                                    <button
                                        type="submit"
                                        @disabled(! $canRestartUi)
                                        title="{{ $device ? 'Kirim perintah restart ke UI Service pada perangkat ' . $device->hostname : ($devices->isNotEmpty() ? 'Kirim perintah restart ke UI Service pada seluruh perangkat aktif aplikasi ' . $managedApp->name : 'Belum ada perangkat aktif terdaftar') }}"
                                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-xl border border-[#7C8794] bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] text-[#11161C] text-[13.5px] font-semibold transition-colors disabled:opacity-45 disabled:cursor-not-allowed"
                                    >
                                        <svg class="w-4 h-4 text-[#46505C] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M21 12a9 9 0 1 1-2.64-6.36"/>
                                            <polyline points="21 3 21 9 15 9"/>
                                        </svg>
                                        <span>Restart UI Service</span>
                                    </button>
                                </form>

                                <button
                                    type="submit"
                                    form="service-config-form"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13.5px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                                >
                                    Simpan &amp; Terbitkan Versi Baru
                                </button>
                            </div>
                        </div>
                    </section>

                    {{-- Riwayat Versi & Rollback --}}
                    <aside data-live-region="remote-config-history" class="xl:col-span-5 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden" aria-labelledby="config-history-heading">
                        <div class="px-5 sm:px-6 py-4 border-b border-[#EDF1F5] flex items-center justify-between gap-2">
                            <h3 id="config-history-heading" class="text-[15px] font-bold text-[#11161C]">
                                Riwayat Versi &amp; Rollback
                            </h3>
                            <span class="inline-flex items-center justify-center min-w-[26px] h-[24px] px-2 rounded-lg bg-[#F2F5F8] border border-[#E2E7EE] text-[12px] font-semibold text-[#46505C] tabular-nums">
                                {{ $history->count() }}
                            </span>
                        </div>

                        <div class="p-5 sm:p-6 space-y-3.5">
                            @forelse ($history as $ver)
                                <div data-live-item="cfg-ver-{{ $ver->config_version }}" class="p-4 rounded-xl border {{ $ver->is_active ? 'border-[#A7D9BF] bg-[#ECF7F1]/45' : 'border-[#E2E7EE] bg-[#F6F8FA]' }}">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono font-bold text-[14px] text-[#11161C]">v{{ $ver->config_version }}</span>
                                            @if ($ver->is_active)
                                                <x-remote-status-badge status="Active" />
                                            @endif
                                            @if ($ver->force_apply)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#FEF7E6] border border-[#E7C87E] text-[#8A4B08] text-[11px] font-semibold">
                                                    Force Apply
                                                </span>
                                            @endif
                                        </div>

                                        @if (! $ver->is_active)
                                            <form method="POST" action="{{ route('remote.configs.rollback', ['scope' => $scope, 'service' => $serviceDefinition->service_key, 'version' => $ver->config_version]) }}">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[34px] px-3 rounded-lg border border-[#E7C87E] bg-[#FEF7E6] hover:bg-[#FCEEC8] active:bg-[#F8E2AA] text-[#7A4106] text-[12px] font-semibold transition-colors"
                                                >
                                                    Rollback ke v{{ $ver->config_version }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>

                                    @if ($ver->change_notes)
                                        <p class="text-[13px] text-[#11161C] mt-2 leading-snug">{{ $ver->change_notes }}</p>
                                    @endif

                                    <div class="text-[12px] text-[#525D6B] mt-1.5">
                                        {{ $ver->updater?->name ?? 'System' }} · {{ $ver->created_at?->format('d M Y, H:i') }}
                                    </div>

                                    <pre class="mt-3 p-3 rounded-xl bg-white border border-[#E2E7EE] text-[11.5px] font-mono text-[#46505C] overflow-x-auto leading-relaxed">{{ json_encode($ver->config_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                </div>
                            @empty
                                @if ($device && $appActiveConfig)
                                    <div class="p-4 rounded-xl border border-[#A7D9BF] bg-[#ECF7F1]/45">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono font-bold text-[13.5px] text-[#11161C]">App v{{ $effectiveAppVersion }} · Config v{{ $appActiveConfig->config_version }}</span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] text-[11px] font-semibold">Inherited</span>
                                        </div>
                                        <p class="text-[13px] text-[#46505C] mt-2 leading-relaxed">
                                            Perangkat memakai konfigurasi aktif aplikasi <strong>{{ $managedApp->name }}</strong>. Simpan form di kiri untuk membuat override khusus perangkat.
                                        </p>
                                        <pre class="mt-3 p-3 rounded-xl bg-white border border-[#E2E7EE] text-[11.5px] font-mono text-[#46505C] overflow-x-auto leading-relaxed">{{ json_encode($inheritedValues, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </div>
                                @elseif ($hasBuilderBaseline)
                                    <div class="p-4 rounded-xl border border-[#D4E3F1] bg-[#EEF4FA]/60">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono font-bold text-[13.5px] text-[#11161C]">App v{{ $effectiveAppVersion }}</span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-white border border-[#D4E3F1] text-[#1E4E79] text-[11px] font-semibold">App Builder Baseline</span>
                                        </div>
                                        <p class="text-[13px] text-[#46505C] mt-2 leading-relaxed">
                                            Konfigurasi awal dari proyek <strong>{{ $builderProject?->name ?? $managedApp->name }}</strong>. Belum ada override runtime baru.
                                        </p>
                                        <pre class="mt-3 p-3 rounded-xl bg-white border border-[#E2E7EE] text-[11.5px] font-mono text-[#46505C] overflow-x-auto leading-relaxed">{{ json_encode($inheritedValues, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </div>
                                @else
                                    <div class="p-8 text-center text-[13px] text-[#525D6B] border border-dashed border-[#7C8794] bg-[#F6F8FA] rounded-xl leading-relaxed">
                                        Belum ada versi konfigurasi tersimpan (<span class="font-mono text-[#11161C]">App v{{ $effectiveAppVersion }}</span>). Simpan konfigurasi pertama pada form di sebelah kiri.
                                    </div>
                                @endif
                            @endforelse
                        </div>
                    </aside>
                </div>
            @endif
        </div>
    </div>
@endsection
