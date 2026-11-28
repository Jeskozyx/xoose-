@php
    $savedIcons = $savedIcons ?? [];
    $isEdit = $isEdit ?? false;

    $currentAppIcon = $currentAppIcon ?? 'heart.ico';
    $currentTrayIcon = $currentTrayIcon ?? $currentAppIcon;

    $savedFilenamesLower = array_map(fn ($item) => strtolower((string) ($item['filename'] ?? '')), $savedIcons);

    $resolveDefaultPreset = static function (string $iconName) use ($savedFilenamesLower): string {
        $lower = strtolower($iconName);
        if ($lower === 'heart.ico' || $lower === '') {
            return 'heart';
        }
        if ($lower === 'chrome.ico') {
            return 'chrome';
        }
        if (in_array($lower, $savedFilenamesLower, true)) {
            return 'saved:' . $iconName;
        }
        return 'custom';
    };

    $defaultAppPreset = $resolveDefaultPreset($currentAppIcon);
    $defaultTrayPreset = $resolveDefaultPreset($currentTrayIcon);

    $appIconEnabled = old('app_icon_section_present')
        ? (bool) old('enable_app_icon')
        : true;

    $selectedAppPreset = old('icon_preset', $errors->has('custom_icon') ? 'custom' : $defaultAppPreset);

    $defaultSeparateTray = strtolower($currentTrayIcon) !== strtolower($currentAppIcon);
    $useSeparateTray = old('tray_icon_section_present')
        ? (bool) old('use_separate_tray_icon')
        : ($errors->has('custom_tray_icon') || $errors->has('tray_icon_preset') ? true : $defaultSeparateTray);

    $selectedTrayPreset = old('tray_icon_preset', $errors->has('custom_tray_icon') ? 'custom' : $defaultTrayPreset);

    $isCustomAppSaved = $currentAppIcon !== '' && !in_array(strtolower($currentAppIcon), ['heart.ico', 'chrome.ico'], true);
    $isCustomTraySaved = $currentTrayIcon !== '' && !in_array(strtolower($currentTrayIcon), ['heart.ico', 'chrome.ico'], true);
@endphp

<div class="pt-5 border-t border-[#EDF1F5] space-y-5" id="dual-icon-selector-root">
    <input type="hidden" name="app_icon_section_present" value="1">
    <input type="hidden" name="tray_icon_section_present" value="1">

    {{-- =====================================================================
         CHECKBOX 1: PILIHAN IKON APLIKASI (DESKTOP, PENYIMPANAN & TASKBAR)
         ===================================================================== --}}
    <div class="rounded-2xl border border-[#E2E7EE] bg-[#F8FAFC] p-4 sm:p-5 space-y-4">
        <label for="enable_app_icon" class="flex items-start justify-between gap-4 cursor-pointer select-none min-h-[44px]">
            <div class="flex items-start gap-3 min-w-0">
                <input
                    type="checkbox"
                    id="enable_app_icon"
                    name="enable_app_icon"
                    value="1"
                    {{ $appIconEnabled ? 'checked' : '' }}
                    class="mt-1 w-5 h-5 rounded border-[#7C8794] accent-[#146C43] shrink-0 cursor-pointer"
                >
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-md bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] text-[11px] font-bold">
                            Pilihan 1
                        </span>
                        <span class="text-[14px] font-bold text-[#11161C]">
                            Ikon Aplikasi (Desktop, Penyimpanan & Taskbar)
                        </span>
                    </div>
                    <p class="text-[12.5px] text-[#525D6B] mt-1 leading-relaxed">
                        Mengatur ikon file <code class="font-mono text-[11.5px] text-[#11161C]">.exe</code> saat diunduh di Desktop, File Explorer (penyimpanan), dan jendela Taskbar Windows.
                    </p>
                </div>
            </div>
            @if ($isEdit)
                <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-lg bg-white border border-[#E2E7EE] text-[11.5px] font-mono text-[#46505C]">
                    {{ $currentAppIcon }}
                </span>
            @endif
        </label>

        <div id="app_icon_disabled_hint" class="{{ $appIconEnabled ? 'hidden' : '' }} px-3.5 py-2.5 rounded-xl bg-white border border-[#E2E7EE] text-[12.5px] text-[#525D6B]">
            Menggunakan ikon bawaan <span class="font-mono font-semibold text-[#11161C]">heart.ico</span> untuk Desktop, Penyimpanan, dan Taskbar.
        </div>

        <fieldset id="app_icon_panel" class="{{ $appIconEnabled ? '' : 'hidden' }} space-y-4">
            <legend class="sr-only">Pilihan Ikon Aplikasi (.ico)</legend>

            {{-- Preset Bawaan + Upload Baru --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <label class="group flex items-start gap-3 p-3.5 rounded-xl border border-[#7C8794]/70 bg-white hover:border-[#146C43] hover:bg-[#F6F8FA] has-[:checked]:border-[#146C43] has-[:checked]:bg-[#ECF7F1]/70 has-[:checked]:ring-1 has-[:checked]:ring-[#146C43] cursor-pointer transition-all min-h-[44px]">
                    <input
                        type="radio"
                        name="icon_preset"
                        value="heart"
                        {{ $selectedAppPreset === 'heart' ? 'checked' : '' }}
                        class="mt-1 w-4 h-4 accent-[#146C43] shrink-0"
                    >
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] shrink-0" aria-hidden="true">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78z"/>
                                </svg>
                            </span>
                            <span class="text-[13px] font-bold text-[#11161C]">Heart Icon</span>
                        </div>
                        <span class="block text-[11.5px] text-[#525D6B] mt-1 leading-snug">Ikon hati bawaan</span>
                    </div>
                </label>

                <label class="group flex items-start gap-3 p-3.5 rounded-xl border border-[#7C8794]/70 bg-white hover:border-[#146C43] hover:bg-[#F6F8FA] has-[:checked]:border-[#146C43] has-[:checked]:bg-[#ECF7F1]/70 has-[:checked]:ring-1 has-[:checked]:ring-[#146C43] cursor-pointer transition-all min-h-[44px]">
                    <input
                        type="radio"
                        name="icon_preset"
                        value="chrome"
                        {{ $selectedAppPreset === 'chrome' ? 'checked' : '' }}
                        class="mt-1 w-4 h-4 accent-[#146C43] shrink-0"
                    >
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-[#EEF4FA] border border-[#C8DAEC] text-[#1E4E79] shrink-0" aria-hidden="true">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                    <circle cx="12" cy="12" r="9"/>
                                    <circle cx="12" cy="12" r="3.5"/>
                                </svg>
                            </span>
                            <span class="text-[13px] font-bold text-[#11161C]">Chrome Stealth</span>
                        </div>
                        <span class="block text-[11.5px] text-[#525D6B] mt-1 leading-snug">Ikon preset Chrome</span>
                    </div>
                </label>

                <label class="group flex items-start gap-3 p-3.5 rounded-xl border border-[#7C8794]/70 bg-white hover:border-[#146C43] hover:bg-[#F6F8FA] has-[:checked]:border-[#146C43] has-[:checked]:bg-[#ECF7F1]/70 has-[:checked]:ring-1 has-[:checked]:ring-[#146C43] cursor-pointer transition-all min-h-[44px]">
                    <input
                        type="radio"
                        name="icon_preset"
                        value="custom"
                        id="radio_custom_icon"
                        {{ $selectedAppPreset === 'custom' ? 'checked' : '' }}
                        class="mt-1 w-4 h-4 accent-[#146C43] shrink-0"
                    >
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] shrink-0" aria-hidden="true">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                    <polyline points="17 8 12 3 7 8"/>
                                    <line x1="12" y1="3" x2="12" y2="15"/>
                                </svg>
                            </span>
                            <span class="text-[13px] font-bold text-[#11161C]">Upload Ikon Baru</span>
                        </div>
                        <span class="block text-[11.5px] text-[#525D6B] mt-1 leading-snug">Otomatis tersimpan ke lokal</span>
                    </div>
                </label>
            </div>

            {{-- Koleksi Ikon Tersimpan Lokal untuk Pilihan 1 --}}
            @if (!empty($savedIcons))
                <div class="space-y-2" data-saved-icons-group="app">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[12px] font-semibold text-[#46505C]">
                            Koleksi Ikon Tersimpan Lokal ({{ count($savedIcons) }})
                        </span>
                        <span class="text-[11.5px] text-[#525D6B]">Klik langsung untuk memakai ulang tanpa upload</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach ($savedIcons as $saved)
                            @php
                                $savedValue = 'saved:' . $saved['filename'];
                                $previewUrl = route('builder.icons.preview', ['filename' => $saved['filename']]);
                                $deleteUrl = route('builder.icons.destroy', ['filename' => $saved['filename']]);
                            @endphp
                            <div
                                data-library-card="{{ $saved['filename'] }}"
                                class="flex items-center justify-between gap-2 p-2.5 rounded-xl border border-[#D5DCE5] bg-white hover:border-[#146C43] has-[:checked]:border-[#146C43] has-[:checked]:bg-[#ECF7F1]/70 has-[:checked]:ring-1 has-[:checked]:ring-[#146C43] transition-all"
                            >
                                <label class="flex items-center gap-2.5 min-w-0 flex-1 cursor-pointer min-h-[44px] sm:min-h-[38px]">
                                    <input
                                        type="radio"
                                        name="icon_preset"
                                        value="{{ $savedValue }}"
                                        {{ $selectedAppPreset === $savedValue ? 'checked' : '' }}
                                        class="w-4 h-4 accent-[#146C43] shrink-0"
                                    >
                                    <img
                                        src="{{ $previewUrl }}"
                                        alt="Ikon {{ $saved['label'] }}"
                                        width="28"
                                        height="28"
                                        class="w-7 h-7 rounded-lg border border-[#E2E7EE] bg-[#F6F8FA] object-contain p-0.5 shrink-0"
                                    >
                                    <div class="min-w-0">
                                        <span class="block text-[12.5px] font-bold text-[#11161C] truncate">{{ $saved['label'] }}</span>
                                        <span class="block text-[11px] font-mono text-[#525D6B] truncate">{{ $saved['filename'] }}</span>
                                    </div>
                                </label>
                                <button
                                    type="button"
                                    data-delete-library-icon="{{ $saved['filename'] }}"
                                    data-delete-url="{{ $deleteUrl }}"
                                    aria-label="Hapus ikon {{ $saved['label'] }} dari koleksi lokal"
                                    title="Hapus dari koleksi lokal"
                                    class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] sm:min-w-[36px] sm:min-h-[36px] rounded-lg border border-[#F2B6C6] bg-[#FFF1F4] text-[#B5143E] hover:bg-[#FFE4EB] transition-colors shrink-0 cursor-pointer"
                                >
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="3 6 5 6 21 6"/>
                                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                        <path d="M10 11v6"/>
                                        <path d="M14 11v6"/>
                                    </svg>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Form Upload Ikon Aplikasi Baru --}}
            <div
                class="p-4 rounded-xl border border-dashed {{ $errors->has('custom_icon') ? 'border-[#C9244F] bg-[#FFF1F4]/60' : 'border-[#7C8794] bg-white' }} {{ $selectedAppPreset === 'custom' ? '' : 'hidden' }}"
                id="custom_icon_wrapper"
            >
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label for="custom_icon" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                            Pilih file .ico Aplikasi (Maksimal 2MB)
                        </label>
                        <input
                            type="file"
                            name="custom_icon"
                            id="custom_icon"
                            accept=".ico,image/x-icon,image/vnd.microsoft.icon"
                            @if ($errors->has('custom_icon')) aria-invalid="true" aria-describedby="custom_icon_error" @endif
                            class="block w-full min-h-[44px] text-[13px] text-[#46505C] file:mr-3 file:min-h-[44px] sm:file:min-h-[40px] file:px-3.5 file:rounded-xl file:border file:border-[#7C8794] file:bg-white file:text-[12.5px] file:font-semibold file:text-[#11161C] hover:file:bg-[#ECF7F1] hover:file:border-[#146C43] transition-colors"
                        >
                    </div>
                    <div>
                        <label for="custom_icon_label" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                            Nama di Koleksi Lokal (Opsional)
                        </label>
                        <input
                            type="text"
                            name="custom_icon_label"
                            id="custom_icon_label"
                            maxlength="60"
                            value="{{ old('custom_icon_label') }}"
                            placeholder="Contoh: Logo Utama App"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#7C8794] bg-white text-[13px] text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15"
                        >
                    </div>
                </div>

                @if ($isEdit && $isCustomAppSaved)
                    <div class="mt-2.5 flex flex-wrap items-center gap-2">
                        <p id="current_custom_icon_badge" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] text-[12px] font-medium font-mono break-all">
                            Ikon saat ini: {{ $currentAppIcon }}
                        </p>
                        <span class="text-[12px] text-[#525D6B]">Biarkan kosong untuk tetap mempertahankan ikon aktif ini.</span>
                    </div>
                @endif

                <p
                    id="custom_icon_selected_name"
                    hidden
                    class="hidden mt-2.5 items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] text-[12px] font-medium font-mono break-all"
                >
                    <span>File dipilih:</span>
                    <span data-selected-filename></span>
                </p>

                @error('custom_icon')
                    <p id="custom_icon_error" role="alert" class="mt-2 text-[12.5px] font-semibold text-[#B5143E]">
                        {{ $message }}
                    </p>
                @enderror

                <p class="mt-2 text-[12px] text-[#525D6B] leading-relaxed">
                    File .ico yang diunggah akan otomatis tersimpan di koleksi lokal agar bisa langsung dipilih ulang di proyek berikutnya.
                </p>
            </div>

            @error('icon_preset')
                <p role="alert" class="text-[12.5px] font-semibold text-[#B5143E]">{{ $message }}</p>
            @enderror
        </fieldset>
    </div>

    {{-- =====================================================================
         CHECKBOX 2: PILIHAN IKON SYSTEM TRAY (BISA BERBEDA DARI PILIHAN 1)
         ===================================================================== --}}
    <div class="rounded-2xl border border-[#E2E7EE] bg-[#F8FAFC] p-4 sm:p-5 space-y-4">
        <label for="use_separate_tray_icon" class="flex items-start justify-between gap-4 cursor-pointer select-none min-h-[44px]">
            <div class="flex items-start gap-3 min-w-0">
                <input
                    type="checkbox"
                    id="use_separate_tray_icon"
                    name="use_separate_tray_icon"
                    value="1"
                    {{ $useSeparateTray ? 'checked' : '' }}
                    class="mt-1 w-5 h-5 rounded border-[#7C8794] accent-[#146C43] shrink-0 cursor-pointer"
                >
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-md bg-[#EEF4FA] border border-[#C8DAEC] text-[#1E4E79] text-[11px] font-bold">
                            Pilihan 2
                        </span>
                        <span class="text-[14px] font-bold text-[#11161C]">
                            Gunakan Ikon Berbeda untuk System Tray
                        </span>
                    </div>
                    <p class="text-[12.5px] text-[#525D6B] mt-1 leading-relaxed">
                        Mengatur ikon kecil di pojok kanan bawah Windows (System Tray). Jika tidak dicentang, System Tray otomatis mengikuti Ikon Aplikasi di Pilihan 1.
                    </p>
                </div>
            </div>
            @if ($isEdit)
                <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-lg bg-white border border-[#E2E7EE] text-[11.5px] font-mono text-[#46505C]">
                    {{ $currentTrayIcon }}
                </span>
            @endif
        </label>

        <div id="tray_icon_same_hint" class="{{ $useSeparateTray ? 'hidden' : '' }} px-3.5 py-2.5 rounded-xl bg-white border border-[#E2E7EE] text-[12.5px] text-[#46505C]">
            Ikon System Tray saat ini mengikuti <strong class="text-[#11161C]">Ikon Aplikasi (Pilihan 1)</strong>. Centang kotak di atas jika ingin memilih ikon tray yang berbeda.
        </div>

        <fieldset id="tray_icon_panel" class="{{ $useSeparateTray ? '' : 'hidden' }} space-y-4">
            <legend class="sr-only">Pilihan Ikon System Tray (.ico)</legend>

            {{-- Preset Bawaan + Upload Tray Baru --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <label class="group flex items-start gap-3 p-3.5 rounded-xl border border-[#7C8794]/70 bg-white hover:border-[#146C43] hover:bg-[#F6F8FA] has-[:checked]:border-[#146C43] has-[:checked]:bg-[#ECF7F1]/70 has-[:checked]:ring-1 has-[:checked]:ring-[#146C43] cursor-pointer transition-all min-h-[44px]">
                    <input
                        type="radio"
                        name="tray_icon_preset"
                        value="heart"
                        {{ $selectedTrayPreset === 'heart' ? 'checked' : '' }}
                        class="mt-1 w-4 h-4 accent-[#146C43] shrink-0"
                    >
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] shrink-0" aria-hidden="true">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78z"/>
                                </svg>
                            </span>
                            <span class="text-[13px] font-bold text-[#11161C]">Heart Icon</span>
                        </div>
                        <span class="block text-[11.5px] text-[#525D6B] mt-1 leading-snug">Ikon hati di System Tray</span>
                    </div>
                </label>

                <label class="group flex items-start gap-3 p-3.5 rounded-xl border border-[#7C8794]/70 bg-white hover:border-[#146C43] hover:bg-[#F6F8FA] has-[:checked]:border-[#146C43] has-[:checked]:bg-[#ECF7F1]/70 has-[:checked]:ring-1 has-[:checked]:ring-[#146C43] cursor-pointer transition-all min-h-[44px]">
                    <input
                        type="radio"
                        name="tray_icon_preset"
                        value="chrome"
                        {{ $selectedTrayPreset === 'chrome' ? 'checked' : '' }}
                        class="mt-1 w-4 h-4 accent-[#146C43] shrink-0"
                    >
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-[#EEF4FA] border border-[#C8DAEC] text-[#1E4E79] shrink-0" aria-hidden="true">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                    <circle cx="12" cy="12" r="9"/>
                                    <circle cx="12" cy="12" r="3.5"/>
                                </svg>
                            </span>
                            <span class="text-[13px] font-bold text-[#11161C]">Chrome Stealth</span>
                        </div>
                        <span class="block text-[11.5px] text-[#525D6B] mt-1 leading-snug">Ikon Chrome di System Tray</span>
                    </div>
                </label>

                <label class="group flex items-start gap-3 p-3.5 rounded-xl border border-[#7C8794]/70 bg-white hover:border-[#146C43] hover:bg-[#F6F8FA] has-[:checked]:border-[#146C43] has-[:checked]:bg-[#ECF7F1]/70 has-[:checked]:ring-1 has-[:checked]:ring-[#146C43] cursor-pointer transition-all min-h-[44px]">
                    <input
                        type="radio"
                        name="tray_icon_preset"
                        value="custom"
                        id="radio_custom_tray_icon"
                        {{ $selectedTrayPreset === 'custom' ? 'checked' : '' }}
                        class="mt-1 w-4 h-4 accent-[#146C43] shrink-0"
                    >
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] shrink-0" aria-hidden="true">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                    <polyline points="17 8 12 3 7 8"/>
                                    <line x1="12" y1="3" x2="12" y2="15"/>
                                </svg>
                            </span>
                            <span class="text-[13px] font-bold text-[#11161C]">Upload Ikon Tray Baru</span>
                        </div>
                        <span class="block text-[11.5px] text-[#525D6B] mt-1 leading-snug">Otomatis tersimpan ke lokal</span>
                    </div>
                </label>
            </div>

            {{-- Koleksi Ikon Tersimpan Lokal untuk Pilihan 2 (System Tray) --}}
            @if (!empty($savedIcons))
                <div class="space-y-2" data-saved-icons-group="tray">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[12px] font-semibold text-[#46505C]">
                            Pilih dari Koleksi Ikon Tersimpan Lokal ({{ count($savedIcons) }})
                        </span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach ($savedIcons as $saved)
                            @php
                                $savedValue = 'saved:' . $saved['filename'];
                                $previewUrl = route('builder.icons.preview', ['filename' => $saved['filename']]);
                            @endphp
                            <label
                                data-library-card="{{ $saved['filename'] }}"
                                class="flex items-center gap-2.5 p-2.5 rounded-xl border border-[#D5DCE5] bg-white hover:border-[#146C43] has-[:checked]:border-[#146C43] has-[:checked]:bg-[#ECF7F1]/70 has-[:checked]:ring-1 has-[:checked]:ring-[#146C43] cursor-pointer transition-all min-h-[44px]"
                            >
                                <input
                                    type="radio"
                                    name="tray_icon_preset"
                                    value="{{ $savedValue }}"
                                    {{ $selectedTrayPreset === $savedValue ? 'checked' : '' }}
                                    class="w-4 h-4 accent-[#146C43] shrink-0"
                                >
                                <img
                                    src="{{ $previewUrl }}"
                                    alt="Ikon tray {{ $saved['label'] }}"
                                    width="28"
                                    height="28"
                                    class="w-7 h-7 rounded-lg border border-[#E2E7EE] bg-[#F6F8FA] object-contain p-0.5 shrink-0"
                                >
                                <div class="min-w-0">
                                    <span class="block text-[12.5px] font-bold text-[#11161C] truncate">{{ $saved['label'] }}</span>
                                    <span class="block text-[11px] font-mono text-[#525D6B] truncate">{{ $saved['filename'] }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Form Upload Ikon Tray Baru --}}
            <div
                class="p-4 rounded-xl border border-dashed {{ $errors->has('custom_tray_icon') ? 'border-[#C9244F] bg-[#FFF1F4]/60' : 'border-[#7C8794] bg-white' }} {{ $selectedTrayPreset === 'custom' ? '' : 'hidden' }}"
                id="custom_tray_icon_wrapper"
            >
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label for="custom_tray_icon" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                            Pilih file .ico System Tray (Maksimal 2MB)
                        </label>
                        <input
                            type="file"
                            name="custom_tray_icon"
                            id="custom_tray_icon"
                            accept=".ico,image/x-icon,image/vnd.microsoft.icon"
                            @if ($errors->has('custom_tray_icon')) aria-invalid="true" aria-describedby="custom_tray_icon_error" @endif
                            class="block w-full min-h-[44px] text-[13px] text-[#46505C] file:mr-3 file:min-h-[44px] sm:file:min-h-[40px] file:px-3.5 file:rounded-xl file:border file:border-[#7C8794] file:bg-white file:text-[12.5px] file:font-semibold file:text-[#11161C] hover:file:bg-[#ECF7F1] hover:file:border-[#146C43] transition-colors"
                        >
                    </div>
                    <div>
                        <label for="custom_tray_icon_label" class="block text-[12.5px] font-semibold text-[#11161C] mb-1.5">
                            Nama di Koleksi Lokal (Opsional)
                        </label>
                        <input
                            type="text"
                            name="custom_tray_icon_label"
                            id="custom_tray_icon_label"
                            maxlength="60"
                            value="{{ old('custom_tray_icon_label') }}"
                            placeholder="Contoh: Ikon Tray Minimalis"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#7C8794] bg-white text-[13px] text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15"
                        >
                    </div>
                </div>

                @if ($isEdit && $isCustomTraySaved)
                    <div class="mt-2.5 flex flex-wrap items-center gap-2">
                        <p class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] text-[12px] font-medium font-mono break-all">
                            Ikon tray saat ini: {{ $currentTrayIcon }}
                        </p>
                        <span class="text-[12px] text-[#525D6B]">Biarkan kosong untuk mempertahankan ikon tray aktif ini.</span>
                    </div>
                @endif

                <p
                    id="custom_tray_icon_selected_name"
                    hidden
                    class="hidden mt-2.5 items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] text-[12px] font-medium font-mono break-all"
                >
                    <span>File dipilih:</span>
                    <span data-selected-filename></span>
                </p>

                @error('custom_tray_icon')
                    <p id="custom_tray_icon_error" role="alert" class="mt-2 text-[12.5px] font-semibold text-[#B5143E]">
                        {{ $message }}
                    </p>
                @enderror

                <p class="mt-2 text-[12px] text-[#525D6B] leading-relaxed">
                    File .ico tray yang diunggah juga otomatis tersimpan ke koleksi lokal Anda.
                </p>
            </div>

            @error('tray_icon_preset')
                <p role="alert" class="text-[12.5px] font-semibold text-[#B5143E]">{{ $message }}</p>
            @enderror
        </fieldset>
    </div>
</div>

<script>
    (function () {
        const enableAppCheckbox = document.getElementById('enable_app_icon');
        const appPanel = document.getElementById('app_icon_panel');
        const appDisabledHint = document.getElementById('app_icon_disabled_hint');

        const separateTrayCheckbox = document.getElementById('use_separate_tray_icon');
        const trayPanel = document.getElementById('tray_icon_panel');
        const traySameHint = document.getElementById('tray_icon_same_hint');

        const syncSectionToggles = () => {
            if (enableAppCheckbox && appPanel && appDisabledHint) {
                const enabled = enableAppCheckbox.checked;
                appPanel.classList.toggle('hidden', !enabled);
                appDisabledHint.classList.toggle('hidden', enabled);
            }
            if (separateTrayCheckbox && trayPanel && traySameHint) {
                const separate = separateTrayCheckbox.checked;
                trayPanel.classList.toggle('hidden', !separate);
                traySameHint.classList.toggle('hidden', separate);
            }
        };

        enableAppCheckbox?.addEventListener('change', syncSectionToggles);
        separateTrayCheckbox?.addEventListener('change', syncSectionToggles);
        syncSectionToggles();

        const bindUploadGroup = (radioName, customRadioId, wrapperId, fileInputId, badgeId) => {
            const customRadio = document.getElementById(customRadioId);
            const wrapper = document.getElementById(wrapperId);
            const fileInput = document.getElementById(fileInputId);
            const badge = document.getElementById(badgeId);
            const badgeText = badge?.querySelector('[data-selected-filename]');

            const syncVisibility = () => {
                if (!wrapper || !customRadio) return;
                wrapper.classList.toggle('hidden', !customRadio.checked);
            };

            const syncFilename = () => {
                if (!fileInput || !badge || !badgeText) return;
                const picked = fileInput.files && fileInput.files[0];
                if (picked) {
                    badgeText.textContent = picked.name;
                    badge.hidden = false;
                    badge.classList.remove('hidden');
                    badge.classList.add('inline-flex');
                    if (customRadio && !customRadio.checked) {
                        customRadio.checked = true;
                        syncVisibility();
                    }
                } else {
                    badgeText.textContent = '';
                    badge.hidden = true;
                    badge.classList.add('hidden');
                    badge.classList.remove('inline-flex');
                }
            };

            document.querySelectorAll(`input[name="${radioName}"]`).forEach((radio) => {
                radio.addEventListener('change', syncVisibility);
            });
            fileInput?.addEventListener('change', syncFilename);
            syncVisibility();
            syncFilename();
        };

        bindUploadGroup('icon_preset', 'radio_custom_icon', 'custom_icon_wrapper', 'custom_icon', 'custom_icon_selected_name');
        bindUploadGroup('tray_icon_preset', 'radio_custom_tray_icon', 'custom_tray_icon_wrapper', 'custom_tray_icon', 'custom_tray_icon_selected_name');

        // Hapus ikon tersimpan dari koleksi lokal via AJAX tanpa men-submit form proyek
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        document.querySelectorAll('[data-delete-library-icon]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const filename = btn.getAttribute('data-delete-library-icon') || '';
                const url = btn.getAttribute('data-delete-url') || '';
                if (!filename || !url) return;
                if (!window.confirm(`Hapus ikon "${filename}" dari koleksi lokal Anda?`)) return;

                btn.disabled = true;
                try {
                    const res = await fetch(url, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) {
                        btn.disabled = false;
                        return;
                    }

                    document.querySelectorAll(`[data-library-card="${CSS.escape(filename)}"]`).forEach((card) => {
                        const radio = card.querySelector('input[type="radio"]');
                        const radioName = radio?.getAttribute('name');
                        const wasChecked = Boolean(radio?.checked);
                        const group = card.closest('[data-saved-icons-group]');
                        card.remove();
                        if (wasChecked && radioName) {
                            const heartFallback = document.querySelector(`input[name="${radioName}"][value="heart"]`);
                            if (heartFallback) {
                                heartFallback.checked = true;
                                heartFallback.dispatchEvent(new Event('change'));
                            }
                        }
                        if (group && group.querySelectorAll('[data-library-card]').length === 0) {
                            group.remove();
                        }
                    });
                } catch (_) {
                    btn.disabled = false;
                }
            });
        });
    })();
</script>
