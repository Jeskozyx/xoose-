{{-- Partial Form Tambah Aturan Domain Browser & Jendela Aplikasi --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Form Tambah Browser Domain Rule --}}
    <section class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden">
        <div class="px-5 sm:px-6 py-4 border-b border-[#EDF1F5] flex flex-wrap items-start justify-between gap-2">
            <div>
                <h3 class="text-[15px] font-bold text-[#11161C]">Tambah Aturan Domain Browser</h3>
                <p class="text-[12.5px] text-[#525D6B] mt-0.5">Mencocokkan seluruh path pada domain target (tanpa wildcard atau skema).</p>
            </div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] font-mono text-[11.5px] font-semibold">
                browser_tab
            </span>
        </div>

        <form method="POST" action="{{ route('remote.capture-rules.rules.store') }}" class="p-5 sm:p-6 space-y-4">
            @csrf
            <input type="hidden" name="scope" value="{{ $scope }}">
            <input type="hidden" name="rule_type" value="browser">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="browser-rule-domain" class="block text-[13px] font-semibold text-[#11161C] mb-1.5">Domain Target *</label>
                    <input
                        id="browser-rule-domain"
                        type="text"
                        name="domain"
                        value="{{ old('rule_type', 'browser') === 'browser' ? old('domain') : '' }}"
                        required
                        placeholder="konstantaedu.com"
                        class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] font-mono transition-colors"
                    >
                </div>
                <div>
                    <label for="browser-rule-id" class="block text-[13px] font-semibold text-[#11161C] mb-1.5">ID Aturan (opsional)</label>
                    <input
                        id="browser-rule-id"
                        type="text"
                        name="id"
                        value="{{ old('rule_type', 'browser') === 'browser' ? old('id') : '' }}"
                        placeholder="konstanta-domain"
                        class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] font-mono transition-colors"
                    >
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <fieldset>
                    <legend class="text-[13px] font-semibold text-[#11161C] mb-2">Target Browser *</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (['chrome' => 'Chrome', 'edge' => 'Edge', 'firefox' => 'Firefox'] as $bKey => $bLabel)
                            <label class="inline-flex items-center gap-2 min-h-[44px] sm:min-h-[38px] px-3 rounded-xl border border-[#E2E7EE] bg-[#F6F8FA] hover:bg-white has-[:checked]:border-[#A7D9BF] has-[:checked]:bg-[#ECF7F1]/55 text-[12.5px] font-medium text-[#11161C] cursor-pointer transition-colors">
                                <input type="checkbox" name="browsers[]" value="{{ $bKey }}" checked class="w-4 h-4 rounded border-[#7C8794] accent-[#146C43]">
                                <span>{{ $bLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <fieldset>
                    <legend class="text-[13px] font-semibold text-[#11161C] mb-2">Skema URL</legend>
                    <div class="flex flex-wrap gap-2">
                        <label class="inline-flex items-center gap-2 min-h-[44px] sm:min-h-[38px] px-3 rounded-xl border border-[#E2E7EE] bg-[#F6F8FA] hover:bg-white has-[:checked]:border-[#A7D9BF] has-[:checked]:bg-[#ECF7F1]/55 text-[12.5px] font-medium text-[#11161C] cursor-pointer transition-colors">
                            <input type="checkbox" name="schemes[]" value="https" checked class="w-4 h-4 rounded border-[#7C8794] accent-[#146C43]">
                            <span class="font-mono">https</span>
                        </label>
                        <label class="inline-flex items-center gap-2 min-h-[44px] sm:min-h-[38px] px-3 rounded-xl border border-[#E2E7EE] bg-[#F6F8FA] hover:bg-white has-[:checked]:border-[#A7D9BF] has-[:checked]:bg-[#ECF7F1]/55 text-[12.5px] font-medium text-[#11161C] cursor-pointer transition-colors">
                            <input type="checkbox" name="schemes[]" value="http" class="w-4 h-4 rounded border-[#7C8794] accent-[#146C43]">
                            <span class="font-mono">http</span>
                        </label>
                    </div>
                </fieldset>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-1">
                <label class="inline-flex items-center gap-2 min-h-[44px] sm:min-h-[38px] px-3.5 rounded-xl border border-[#E2E7EE] bg-[#F6F8FA] hover:bg-white has-[:checked]:border-[#A7D9BF] has-[:checked]:bg-[#ECF7F1]/55 text-[12.5px] font-medium text-[#11161C] cursor-pointer transition-colors">
                    <input type="hidden" name="include_subdomains" value="0">
                    <input type="checkbox" name="include_subdomains" value="1" checked class="w-4 h-4 rounded border-[#7C8794] accent-[#146C43]">
                    <span>Sertakan Subdomain (<span class="font-mono">*.domain</span>)</span>
                </label>
                <label class="inline-flex items-center gap-2 min-h-[44px] sm:min-h-[38px] px-3.5 rounded-xl border border-[#E2E7EE] bg-[#F6F8FA] hover:bg-white has-[:checked]:border-[#A7D9BF] has-[:checked]:bg-[#ECF7F1]/55 text-[12.5px] font-medium text-[#11161C] cursor-pointer transition-colors">
                    <input type="hidden" name="enabled" value="0">
                    <input type="checkbox" name="enabled" value="1" checked class="w-4 h-4 rounded border-[#7C8794] accent-[#146C43]">
                    <span>Langsung Aktifkan</span>
                </label>
            </div>

            <div class="pt-3 border-t border-[#EDF1F5]">
                <button
                    type="submit"
                    class="w-full sm:w-auto inline-flex items-center justify-center min-h-[44px] px-5 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                >
                    + Simpan Aturan Domain (Live)
                </button>
            </div>
        </form>
    </section>

    {{-- Form Tambah Application Window Rule (MSS Terpisah) --}}
    <section class="rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_1px_2px_rgba(17,22,28,0.03)] overflow-hidden">
        <div class="px-5 sm:px-6 py-4 border-b border-[#EDF1F5] flex flex-wrap items-start justify-between gap-2">
            <div>
                <h3 class="text-[15px] font-bold text-[#11161C]">Tambah Aturan Jendela Aplikasi (MSS)</h3>
                <p class="text-[12.5px] text-[#525D6B] mt-0.5">
                    Menangkap via MSS hanya saat jendela proses fokus (<span class="font-mono text-[#11161C]">GetForegroundWindow</span>).
                </p>
            </div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-[#EEF4FA] border border-[#D4E3F1] text-[#1E4E79] font-mono text-[11.5px] font-semibold">
                active_window
            </span>
        </div>

        <form method="POST" action="{{ route('remote.capture-rules.rules.store') }}" class="p-5 sm:p-6 space-y-4">
            @csrf
            <input type="hidden" name="scope" value="{{ $scope }}">
            <input type="hidden" name="rule_type" value="window">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="window-rule-process" class="block text-[13px] font-semibold text-[#11161C] mb-1.5">Nama Proses Windows *</label>
                    <input
                        id="window-rule-process"
                        type="text"
                        name="process"
                        value="{{ old('rule_type') === 'window' ? old('process') : '' }}"
                        required
                        placeholder="chrome.exe"
                        class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] font-mono transition-colors"
                    >
                </div>
                <div>
                    <label for="window-rule-id" class="block text-[13px] font-semibold text-[#11161C] mb-1.5">ID Aturan (opsional)</label>
                    <input
                        id="window-rule-id"
                        type="text"
                        name="id"
                        value="{{ old('rule_type') === 'window' ? old('id') : '' }}"
                        placeholder="chrome-window"
                        class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] font-mono transition-colors"
                    >
                </div>
            </div>

            <div>
                <label for="window-rule-title" class="block text-[13px] font-semibold text-[#11161C] mb-1.5">Filter Kata di Judul Jendela (opsional)</label>
                <input
                    id="window-rule-title"
                    type="text"
                    name="window_title_contains"
                    value="{{ old('rule_type') === 'window' ? old('window_title_contains') : '' }}"
                    placeholder="Contoh: Tryout atau Konstanta"
                    class="w-full rounded-xl border border-[#7C8794] bg-white text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 min-h-[44px] px-3.5 text-[13.5px] transition-colors"
                >
                <p class="mt-1.5 text-[12px] text-[#525D6B]">Kosongkan untuk mencocokkan semua judul jendela dari proses tersebut.</p>
            </div>

            <div class="flex items-center gap-3 pt-1">
                <label class="inline-flex items-center gap-2 min-h-[44px] sm:min-h-[38px] px-3.5 rounded-xl border border-[#E2E7EE] bg-[#F6F8FA] hover:bg-white has-[:checked]:border-[#A7D9BF] has-[:checked]:bg-[#ECF7F1]/55 text-[12.5px] font-medium text-[#11161C] cursor-pointer transition-colors">
                    <input type="hidden" name="enabled" value="0">
                    <input type="checkbox" name="enabled" value="1" checked class="w-4 h-4 rounded border-[#7C8794] accent-[#146C43]">
                    <span>Langsung Aktifkan</span>
                </label>
            </div>

            <div class="pt-3 border-t border-[#EDF1F5]">
                <button
                    type="submit"
                    class="w-full sm:w-auto inline-flex items-center justify-center min-h-[44px] px-5 rounded-xl bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] border border-[#7C8794] text-[#11161C] text-[13px] font-semibold transition-colors"
                >
                    + Simpan Aturan Window (Live)
                </button>
            </div>
        </form>
    </section>
</div>
