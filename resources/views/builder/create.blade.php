@extends('layouts.app')

@section('title', 'Buat Proyek Aplikasi Baru - Xoose')

@php
    $activeMenu = 'builder';
@endphp

@section('content')
    {{-- Top Bar --}}
    <header class="shrink-0 bg-white border-b border-[#E2E7EE] px-4 sm:px-6 lg:px-8 py-3">
        <div class="max-w-5xl mx-auto flex flex-wrap items-center justify-between gap-3">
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
                    <a href="{{ route('dashboard') }}" class="hover:text-[#146C43] transition-colors hidden sm:inline">Xoose</a>
                    <span class="text-[#7C8794] hidden sm:inline" aria-hidden="true">/</span>
                    <a href="{{ route('builder.projects.index') }}" class="hover:text-[#146C43] transition-colors truncate">Application Builder</a>
                    <span class="text-[#7C8794]" aria-hidden="true">/</span>
                    <span class="text-[#11161C] font-semibold truncate">Buat Proyek</span>
                </nav>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <x-live-sync-badge :compact="true" class="shrink-0" />

                <a
                    href="{{ route('builder.projects.index') }}"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[40px] px-3.5 rounded-xl bg-white border border-[#7C8794] text-[#11161C] text-[13px] font-semibold hover:bg-[#F6F8FA] active:bg-[#E8EDF2] transition-colors shrink-0"
                >
                    <svg class="w-4 h-4 text-[#46505C] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M15 18l-6-6 6-6"/>
                    </svg>
                    <span>Kembali</span>
                </a>
            </div>
        </div>
    </header>

    {{-- Main Workspace --}}
    <div
        class="flex-1 overflow-y-auto bg-[#F5F7F9]"
        data-live-sync
        data-live-endpoint="{{ route('live-sync.revision') }}"
        data-live-channel="builder.create"
    >
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-16">
            {{-- Page Header --}}
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div>
                    <p class="text-[13px] font-semibold text-[#146C43]">Proyek Baru</p>
                    <h1 class="text-[24px] sm:text-[28px] font-bold tracking-[-0.025em] text-[#11161C] leading-tight mt-0.5">
                        Konfigurasi Proyek Aplikasi
                    </h1>
                    <p class="text-[14px] text-[#46505C] mt-1 leading-relaxed">
                        Atur identitas, ikon, fitur, dan parameter build untuk menyiapkan workspace terisolasi.
                    </p>
                </div>

                <div class="inline-flex items-center gap-2 self-start sm:self-end px-3.5 py-2 rounded-xl bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] text-[12.5px] font-semibold">
                    <svg class="w-4 h-4 text-[#146C43] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                    </svg>
                    <span>Template: {{ $template->name }} (v{{ $template->version }})</span>
                </div>
            </div>

            {{-- Validation Error Alert --}}
            @if ($errors->any())
                <div role="alert" class="p-4 sm:p-5 rounded-2xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E]">
                    <div class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-[#B5143E] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        <div class="min-w-0">
                            <p class="text-[14px] font-bold text-[#8F0F32]">Terdapat kesalahan pengisian formulir:</p>
                            <ul class="list-disc list-inside space-y-1 text-[13px] mt-1.5 text-[#B5143E]">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Form --}}
            <form method="POST" action="{{ route('builder.projects.store') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf

                {{-- Seksi 1: Identitas & Ikon Aplikasi --}}
                <section class="p-5 sm:p-6 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] space-y-6">
                    <div class="flex items-start gap-3 pb-4 border-b border-[#EDF1F5]">
                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] text-[12.5px] font-bold shrink-0 mt-0.5">1</span>
                        <div>
                            <h2 class="text-[16px] font-bold text-[#11161C]">Identitas & Ikon Aplikasi</h2>
                            <p class="text-[13px] text-[#525D6B] mt-0.5">Tentukan nama tampilan, slug unik folder workspace, dan ikon executable Windows.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="name" class="block text-[13px] font-semibold text-[#11161C] mb-1.5">
                                Nama Aplikasi <span class="text-[#B5143E]" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="text"
                                name="name"
                                id="name"
                                value="{{ old('name', 'LoveYou Sweetheart') }}"
                                required
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#7C8794] bg-white text-[14px] text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 transition-colors"
                                placeholder="Contoh: LoveYou Spesial"
                            >
                            <p class="text-[12px] text-[#525D6B] mt-1.5 leading-relaxed">
                                Nama yang tampil pada judul jendela dan system tray.
                            </p>
                        </div>

                        <div>
                            <label for="slug" class="block text-[13px] font-semibold text-[#11161C] mb-1.5">
                                Project Slug (Folder & ID) <span class="text-[#B5143E]" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="text"
                                name="slug"
                                id="slug"
                                value="{{ old('slug', $suggestedSlug ?? 'loveyou-app') }}"
                                required
                                pattern="^[a-z0-9]+(-[a-z0-9]+)*$"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border {{ $errors->has('slug') ? 'border-[#C9244F] focus:border-[#C9244F] focus:ring-[#C9244F]/15' : 'border-[#7C8794] focus:border-[#146C43] focus:ring-[#146C43]/15' }} bg-white text-[14px] font-mono text-[#11161C] placeholder-[#525D6B] focus:outline-none focus:ring-2 transition-colors"
                                placeholder="{{ $suggestedSlug ?? 'loveyou-app' }}"
                            >
                            @error('slug')
                                <p role="alert" class="text-[12px] text-[#B5143E] font-semibold mt-1.5">{{ $message }}</p>
                            @enderror
                            <p id="slug-duplicate-warning" role="alert" class="hidden text-[12px] text-[#B5143E] font-semibold mt-1.5">
                                Slug ini sudah digunakan oleh proyek lain. Silakan ubah atau tambahkan angka (contoh: <span id="slug-duplicate-suggestion">{{ $suggestedSlug ?? 'loveyou-app-2' }}</span>).
                            </p>
                            <p class="text-[12px] text-[#525D6B] mt-1.5 leading-relaxed">
                                Hanya huruf kecil, angka, dan tanda hubung (-) tanpa spasi.
                            </p>
                        </div>
                    </div>

                    {{-- Pilihan Ikon Aplikasi (Desktop/Penyimpanan/Taskbar) & Ikon System Tray --}}
                    @include('builder.partials.icon-selector', [
                        'savedIcons' => $savedIcons ?? [],
                        'isEdit' => false,
                        'currentAppIcon' => 'heart.ico',
                        'currentTrayIcon' => 'heart.ico',
                    ])
                </section>

                {{-- Seksi 2: Pengaturan Fitur & Izin (Feature Flags) --}}
                <section class="p-5 sm:p-6 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] space-y-5">
                    <div class="flex items-start gap-3 pb-4 border-b border-[#EDF1F5]">
                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] text-[12.5px] font-bold shrink-0 mt-0.5">2</span>
                        <div>
                            <h2 class="text-[16px] font-bold text-[#11161C]">Pengaturan Fitur & Izin (Feature Flags)</h2>
                            <p class="text-[13px] text-[#525D6B] mt-0.5">Aktifkan perilaku aplikasi yang diperlukan saat berjalan di perangkat target.</p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        @foreach ($schema['features'] as $feat)
                            @php
                                $key = $feat['key'];
                                $defaultVal = $schema['defaults']['features'][$key] ?? false;
                                $isChecked = old("features.{$key}", $defaultVal);
                            @endphp
                            <div>
                                <input type="hidden" name="features[{{ $key }}]" value="0">
                                <label
                                    for="feat_{{ $key }}"
                                    class="flex items-start justify-between gap-4 p-4 rounded-xl border border-[#E2E7EE] bg-white hover:border-[#146C43]/60 hover:bg-[#F6F8FA] has-[:checked]:border-[#146C43] has-[:checked]:bg-[#ECF7F1]/60 cursor-pointer transition-all"
                                >
                                    <div class="min-w-0">
                                        <span class="block text-[14px] font-semibold text-[#11161C]">{{ $feat['label'] }}</span>
                                        <span class="block text-[12.5px] text-[#525D6B] mt-1 leading-relaxed">{{ $feat['description'] }}</span>
                                    </div>
                                    <input
                                        type="checkbox"
                                        name="features[{{ $key }}]"
                                        id="feat_{{ $key }}"
                                        value="1"
                                        {{ $isChecked ? 'checked' : '' }}
                                        class="w-5 h-5 rounded accent-[#146C43] border-[#7C8794] shrink-0 mt-0.5 cursor-pointer"
                                    >
                                </label>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- Seksi 3: Parameter Konfigurasi Dinamis --}}
                <section class="p-5 sm:p-6 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] space-y-5">
                    <div class="flex items-start gap-3 pb-4 border-b border-[#EDF1F5]">
                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] text-[12.5px] font-bold shrink-0 mt-0.5">3</span>
                        <div>
                            <h2 class="text-[16px] font-bold text-[#11161C]">Parameter Konfigurasi (config.ini & Template)</h2>
                            <p class="text-[13px] text-[#525D6B] mt-0.5">Nilai ini ditulis langsung ke file konfigurasi dan manifest workspace saat proyek dibuat.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        @foreach ($schema['configuration'] as $conf)
                            @php
                                $key = $conf['key'];
                                $defaultVal = $schema['defaults']['configuration'][$key] ?? '';
                                $currentVal = old("configuration.{$key}", $defaultVal);
                            @endphp
                            <div class="{{ in_array($key, ['supabase_url', 'supabase_key', 'date_invitation_text']) ? 'md:col-span-2' : '' }}">
                                <label for="conf_{{ $key }}" class="block text-[13px] font-semibold text-[#11161C] mb-1.5">
                                    {{ $conf['label'] }}
                                    @if (!empty($conf['required']))
                                        <span class="text-[#B5143E]" aria-hidden="true">*</span>
                                    @endif
                                </label>

                                @if ($conf['type'] === 'select')
                                    <select
                                        name="configuration[{{ $key }}]"
                                        id="conf_{{ $key }}"
                                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#7C8794] bg-white text-[14px] text-[#11161C] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 transition-colors"
                                    >
                                        @foreach ($conf['options'] as $opt)
                                            <option value="{{ $opt }}" {{ $currentVal == $opt ? 'selected' : '' }}>{{ strtoupper($opt) }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($conf['type'] === 'integer')
                                    <input
                                        type="number"
                                        name="configuration[{{ $key }}]"
                                        id="conf_{{ $key }}"
                                        value="{{ $currentVal }}"
                                        min="{{ $conf['min'] ?? 1 }}"
                                        max="{{ $conf['max'] ?? 3600 }}"
                                        {{ !empty($conf['required']) ? 'required' : '' }}
                                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#7C8794] bg-white text-[14px] text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 transition-colors"
                                    >
                                @else
                                    <div class="flex flex-col sm:flex-row gap-2.5">
                                        <input
                                            type="text"
                                            name="configuration[{{ $key }}]"
                                            id="conf_{{ $key }}"
                                            value="{{ $currentVal }}"
                                            {{ !empty($conf['required']) ? 'required' : '' }}
                                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#7C8794] bg-white text-[14px] text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 transition-colors"
                                        >
                                        @if ($key === 'date_invitation_text')
                                            <div class="shrink-0 flex items-center">
                                                <label for="quick_date_picker" class="sr-only">Pilih tanggal dan waktu dari kalender</label>
                                                <input
                                                    type="datetime-local"
                                                    id="quick_date_picker"
                                                    title="Pilih dari kalender untuk mengisi Teks Tanggal & Countdown otomatis"
                                                    class="w-full sm:w-auto min-h-[44px] px-3.5 py-2 rounded-xl border border-[#7C8794] bg-[#F6F8FA] hover:bg-white text-[13px] text-[#11161C] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 cursor-pointer transition-colors"
                                                >
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                @if (!empty($conf['description']))
                                    <p class="text-[12px] text-[#525D6B] mt-1.5 leading-relaxed">{{ $conf['description'] }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- Form Actions --}}
                <div class="p-4 sm:p-5 rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-[12.5px] text-[#525D6B]">
                        Revisi #1 dan workspace terisolasi akan dibuat otomatis setelah disimpan.
                    </p>
                    <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
                        <a
                            href="{{ route('builder.projects.index') }}"
                            class="inline-flex items-center justify-center min-h-[44px] px-5 rounded-xl bg-white border border-[#7C8794] text-[13.5px] font-semibold text-[#11161C] hover:bg-[#F6F8FA] active:bg-[#E8EDF2] transition-colors"
                        >
                            Batal
                        </a>
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-2 min-h-[44px] px-6 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13.5px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                        >
                            <span>Simpan & Inisialisasi Workspace</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Auto-generate unique slug from name if slug not manually edited + live duplicate check
        const nameInput = document.getElementById('name');
        const slugInput = document.getElementById('slug');
        const slugDuplicateWarning = document.getElementById('slug-duplicate-warning');
        const slugDuplicateSuggestion = document.getElementById('slug-duplicate-suggestion');
        const existingSlugs = new Set(
            (@json($existingSlugs ?? [])).map(slug => String(slug || '').trim().toLowerCase()).filter(Boolean)
        );
        let slugManual = false;

        function deduplicateSlug(base) {
            if (!base) return '';
            let candidate = base;
            let counter = 2;
            while (existingSlugs.has(candidate)) {
                candidate = `${base}-${counter}`;
                counter++;
            }
            return candidate;
        }

        function checkSlugDuplicate() {
            if (!slugInput) return;
            const current = (slugInput.value || '').trim().toLowerCase();
            const isDuplicate = current !== '' && existingSlugs.has(current);
            if (slugDuplicateWarning) {
                slugDuplicateWarning.classList.toggle('hidden', !isDuplicate);
            }
            if (isDuplicate && slugDuplicateSuggestion) {
                const base = current.replace(/-\d+$/, '') || 'loveyou-app';
                slugDuplicateSuggestion.textContent = deduplicateSlug(base);
            }
            slugInput.classList.toggle('border-[#C9244F]', isDuplicate);
            slugInput.classList.toggle('border-[#7C8794]', !isDuplicate);
            if (isDuplicate) {
                slugInput.setAttribute('aria-invalid', 'true');
            } else {
                slugInput.removeAttribute('aria-invalid');
            }
        }

        slugInput?.addEventListener('input', () => {
            slugManual = true;
            checkSlugDuplicate();
        });

        nameInput?.addEventListener('input', () => {
            if (!slugManual && slugInput) {
                const rawSlug = nameInput.value
                    .toLowerCase()
                    .trim()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '');
                slugInput.value = deduplicateSlug(rawSlug);
                checkSlugDuplicate();
            }
        });

        // Silently sync existing slugs from Live Sync without ever touching form inputs
        window.addEventListener('xoose:live-revision', (event) => {
            const nextSlugs = event?.detail?.meta?.existing_slugs;
            if (!Array.isArray(nextSlugs)) return;
            existingSlugs.clear();
            nextSlugs.forEach((slug) => {
                const normalized = String(slug || '').trim().toLowerCase();
                if (normalized !== '') {
                    existingSlugs.add(normalized);
                }
            });
            checkSlugDuplicate();
        });

        checkSlugDuplicate();

        // Two-way sync between Teks Tanggal Undangan, Kalender Picker, & Target Waktu Countdown
        (function() {
            const textInput = document.getElementById('conf_date_invitation_text');
            const targetInput = document.getElementById('conf_date_countdown_target');
            const picker = document.getElementById('quick_date_picker');
            if (!textInput || !targetInput) return;

            const monthsMap = {
                januari: 1, jan: 1, january: 1,
                februari: 2, feb: 2, pebruari: 2, february: 2,
                maret: 3, mar: 3, march: 3,
                april: 4, apr: 4,
                mei: 5, may: 5,
                juni: 6, jun: 6, june: 6,
                juli: 7, jul: 7, july: 7,
                agustus: 8, agu: 8, ags: 8, aug: 8, august: 8,
                september: 9, sep: 9, sept: 9,
                oktober: 10, okt: 10, oct: 10, october: 10,
                november: 11, nov: 11, nopember: 11, nop: 11,
                desember: 12, des: 12, dec: 12, december: 12
            };
            const idDays = ['MINGGU', 'SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU'];
            const idMonths = ['JANUARI', 'FEBRUARI', 'MARET', 'APRIL', 'MEI', 'JUNI', 'JULI', 'AGUSTUS', 'SEPTEMBER', 'OKTOBER', 'NOVEMBER', 'DESEMBER'];

            function pad2(n) { return String(n).padStart(2, '0'); }

            function syncTargetFromText() {
                const raw = (textInput.value || '').trim().toLowerCase();
                if (!raw) return;
                let y, m, d;
                const mNames = Object.keys(monthsMap).sort((a, b) => b.length - a.length).join('|');
                const r1 = new RegExp(`\\b(\\d{1,2})\\s+(${mNames})\\s+(\\d{4})\\b`, 'i').exec(raw);
                if (r1) {
                    d = parseInt(r1[1], 10);
                    m = monthsMap[r1[2].toLowerCase()];
                    y = parseInt(r1[3], 10);
                } else {
                    const r2 = /\b(\d{4})[-/](\d{1,2})[-/](\d{1,2})\b/.exec(raw);
                    const r3 = /\b(\d{1,2})[-/](\d{1,2})[-/](\d{4})\b/.exec(raw);
                    if (r2) { y = +r2[1]; m = +r2[2]; d = +r2[3]; }
                    else if (r3) { d = +r3[1]; m = +r3[2]; y = +r3[3]; }
                }
                if (!y || !m || !d) return;

                let hh = 19, mm = 0;
                const rem = r1 ? (raw.slice(0, r1.index) + ' ' + raw.slice(r1.index + r1[0].length)) : raw;
                const tm = /(?:•|pukul|jam|\b)\s*([01]?\d|2[0-3])[:\.]([0-5]\d)\b/.exec(rem);
                if (tm) {
                    hh = parseInt(tm[1], 10);
                    mm = parseInt(tm[2], 10);
                }
                targetInput.value = `${y}-${pad2(m)}-${pad2(d)}T${pad2(hh)}:${pad2(mm)}:00+07:00`;
                if (picker) {
                    picker.value = `${y}-${pad2(m)}-${pad2(d)}T${pad2(hh)}:${pad2(mm)}`;
                }
            }

            textInput.addEventListener('input', syncTargetFromText);

            if (picker) {
                picker.addEventListener('change', () => {
                    if (!picker.value) return;
                    const dt = new Date(picker.value);
                    if (isNaN(dt.getTime())) return;
                    const y = dt.getFullYear(), m = dt.getMonth(), d = dt.getDate();
                    const hh = pad2(dt.getHours()), mm = pad2(dt.getMinutes());
                    textInput.value = `${idDays[dt.getDay()]}, ${d} ${idMonths[m]} ${y} • ${hh}.${mm}`;
                    targetInput.value = `${y}-${pad2(m + 1)}-${pad2(d)}T${hh}:${mm}:00+07:00`;
                });
            }
        })();
    </script>
@endsection
