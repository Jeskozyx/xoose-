{{-- Modal Bersihkan Resource Supabase --}}
<div
    id="cleanupModal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="cleanup-modal-title"
    aria-hidden="true"
    class="hidden fixed inset-0 z-50 items-center justify-center bg-[#11161C]/50 backdrop-blur-[2px] p-4"
>
    <div class="w-full max-w-lg max-h-[90dvh] flex flex-col rounded-2xl bg-white shadow-2xl border border-[#D5DCE5] overflow-hidden">
        {{-- Modal Header --}}
        <div class="p-5 sm:p-6 border-b border-[#EDF1F5] flex items-start justify-between gap-3 shrink-0">
            <div class="flex items-start gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 id="cleanup-modal-title" class="text-[16px] font-bold text-[#11161C]">Kelola Sumber Daya Supabase</h3>
                    <p class="text-[12.5px] text-[#525D6B] mt-0.5 leading-relaxed">Hapus data rekaman dan file storage untuk menghemat kuota cloud.</p>
                </div>
            </div>
            <button
                type="button"
                id="cleanup-modal-close-btn"
                onclick="closeCleanupModal()"
                aria-label="Tutup dialog kelola sumber daya Supabase"
                class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] sm:min-w-[36px] sm:min-h-[36px] -mr-1.5 -mt-1 rounded-xl text-[#46505C] hover:text-[#11161C] hover:bg-[#F2F5F8] transition-colors shrink-0"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        {{-- Live Stats Bar --}}
        <div class="bg-[#F6F8FA] px-5 sm:px-6 py-3.5 border-b border-[#EDF1F5] grid grid-cols-2 divide-x divide-[#E2E7EE] text-center shrink-0">
            <div class="px-2">
                <span class="text-[#525D6B] block text-[11.5px] font-medium">Database Screenshot</span>
                <span id="stat-screenshots" class="font-bold text-[#11161C] font-mono text-[14px] tabular-nums mt-0.5 block">Memuat...</span>
            </div>
            <div class="px-2">
                <span class="text-[#525D6B] block text-[11.5px] font-medium">Profil Pengguna</span>
                <span id="stat-users" class="font-bold text-[#11161C] font-mono text-[14px] tabular-nums mt-0.5 block">Memuat...</span>
            </div>
        </div>

        {{-- Form Cleanup --}}
        <form method="POST" action="{{ route('builder.resources.cleanup') }}" id="cleanupForm" onsubmit="return confirmSubmitCleanup(event)" class="flex-1 flex flex-col min-h-0">
            @csrf
            <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-3">
                <p class="text-[12.5px] font-semibold text-[#46505C]">Pilih Aksi Pembersihan</p>

                <label class="flex items-start gap-3 p-4 rounded-xl border border-[#E2E7EE] bg-white hover:border-[#7C8794] hover:bg-[#F6F8FA] has-[:checked]:border-[#C9244F] has-[:checked]:bg-[#FFF1F4]/60 cursor-pointer transition-all">
                    <input
                        type="radio"
                        name="action"
                        value="screenshots"
                        class="mt-0.5 w-4 h-4 accent-[#B5143E] shrink-0"
                        checked
                        onchange="toggleUserSelect(false)"
                    >
                    <div class="min-w-0">
                        <span class="block text-[13.5px] font-bold text-[#11161C]">Hapus Semua Screenshot & File Storage</span>
                        <span class="block text-[12px] text-[#525D6B] mt-0.5 leading-relaxed">
                            Mengosongkan tabel <code class="font-mono text-[#11161C]">hasil_ss</code> dan menghapus semua foto di Supabase Storage. Profil user tetap aman.
                        </span>
                    </div>
                </label>

                <label class="flex items-start gap-3 p-4 rounded-xl border border-[#E2E7EE] bg-white hover:border-[#7C8794] hover:bg-[#F6F8FA] has-[:checked]:border-[#C9244F] has-[:checked]:bg-[#FFF1F4]/60 cursor-pointer transition-all">
                    <input
                        type="radio"
                        name="action"
                        value="users"
                        class="mt-0.5 w-4 h-4 accent-[#B5143E] shrink-0"
                        onchange="toggleUserSelect(false)"
                    >
                    <div class="min-w-0">
                        <span class="block text-[13.5px] font-bold text-[#11161C]">Hapus Semua Pengguna (User Responses)</span>
                        <span class="block text-[12px] text-[#525D6B] mt-0.5 leading-relaxed">
                            Mengosongkan daftar pengguna atau folder di tabel <code class="font-mono text-[#11161C]">user_responses</code>.
                        </span>
                    </div>
                </label>

                <label class="flex items-start gap-3 p-4 rounded-xl border border-[#F2B6C6] bg-[#FFF1F4]/45 hover:bg-[#FFF1F4]/80 has-[:checked]:border-[#B5143E] has-[:checked]:bg-[#FFF1F4] cursor-pointer transition-all">
                    <input
                        type="radio"
                        name="action"
                        value="all"
                        class="mt-0.5 w-4 h-4 accent-[#B5143E] shrink-0"
                        onchange="toggleUserSelect(false)"
                    >
                    <div class="min-w-0">
                        <span class="block text-[13.5px] font-bold text-[#8F0F32]">Reset Total (Hapus Screenshot, Storage & Pengguna)</span>
                        <span class="block text-[12px] text-[#B5143E] mt-0.5 leading-relaxed">
                            Mengosongkan seluruh data Supabase secara tuntas (Fresh Reset).
                        </span>
                    </div>
                </label>

                <label class="flex items-start gap-3 p-4 rounded-xl border border-[#E2E7EE] bg-white hover:border-[#7C8794] hover:bg-[#F6F8FA] has-[:checked]:border-[#C9244F] has-[:checked]:bg-[#FFF1F4]/60 cursor-pointer transition-all">
                    <input
                        type="radio"
                        name="action"
                        value="user"
                        class="mt-0.5 w-4 h-4 accent-[#B5143E] shrink-0"
                        id="radio-user"
                        onchange="toggleUserSelect(true)"
                    >
                    <div class="flex-1 min-w-0">
                        <span class="block text-[13.5px] font-bold text-[#11161C]">Hapus Pengguna Tertentu</span>
                        <span class="block text-[12px] text-[#525D6B] mt-0.5 leading-relaxed">
                            Hapus screenshot dan profil untuk satu nama user saja.
                        </span>

                        <div id="user-select-container" class="hidden mt-3">
                            <label for="user-select" class="sr-only">Pilih nama pengguna yang akan dihapus</label>
                            <select
                                name="user_name"
                                id="user-select"
                                class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#7C8794] bg-white text-[13.5px] text-[#11161C] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 transition-colors"
                            >
                                <option value="">Pilih Pengguna...</option>
                            </select>
                        </div>
                    </div>
                </label>

                <div
                    id="cleanup-inline-error"
                    role="alert"
                    aria-live="assertive"
                    class="hidden p-3 rounded-xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#B5143E] text-[12.5px] font-medium"
                ></div>
            </div>

            {{-- Footer --}}
            <div class="px-5 sm:px-6 py-4 bg-[#F6F8FA] border-t border-[#EDF1F5] flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2.5 shrink-0">
                <button
                    type="button"
                    onclick="closeCleanupModal()"
                    class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[40px] px-4 rounded-xl bg-white border border-[#7C8794] text-[#11161C] text-[13px] font-semibold hover:bg-[#E8EDF2] transition-colors"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    id="submit-cleanup-btn"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[40px] px-5 rounded-xl bg-[#B5143E] hover:bg-[#8F0F32] active:bg-[#730A26] text-white text-[13px] font-semibold shadow-sm transition-colors disabled:opacity-60"
                >
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    </svg>
                    <span>Konfirmasi & Bersihkan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    let cleanupLastTrigger = null;

    function isCleanupModalOpen() {
        const modal = document.getElementById('cleanupModal');
        return Boolean(modal && !modal.classList.contains('hidden'));
    }

    function clearCleanupError() {
        const errEl = document.getElementById('cleanup-inline-error');
        if (errEl) {
            errEl.textContent = '';
            errEl.classList.add('hidden');
        }
    }

    function showCleanupError(message) {
        const errEl = document.getElementById('cleanup-inline-error');
        if (errEl) {
            errEl.textContent = message;
            errEl.classList.remove('hidden');
        }
    }

    function openCleanupModal(preselectedUser = null, triggerEl = null) {
        const modal = document.getElementById('cleanupModal');
        if (!modal) return;
        cleanupLastTrigger = triggerEl || document.activeElement;
        clearCleanupError();
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
        loadResourceStats(preselectedUser);

        requestAnimationFrame(() => {
            const closeBtn = document.getElementById('cleanup-modal-close-btn');
            if (closeBtn) closeBtn.focus();
        });
    }

    function closeCleanupModal() {
        const modal = document.getElementById('cleanupModal');
        if (!modal || !isCleanupModalOpen()) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
        clearCleanupError();

        if (cleanupLastTrigger && typeof cleanupLastTrigger.focus === 'function' && cleanupLastTrigger.offsetParent !== null) {
            cleanupLastTrigger.focus();
        }
        cleanupLastTrigger = null;
    }

    function toggleUserSelect(show) {
        const container = document.getElementById('user-select-container');
        clearCleanupError();
        if (!container) return;
        container.classList.toggle('hidden', !show);
    }

    function loadResourceStats(preselectedUser = null) {
        const ssEl = document.getElementById('stat-screenshots');
        const uEl = document.getElementById('stat-users');
        const selectEl = document.getElementById('user-select');

        if (ssEl) ssEl.textContent = 'Memuat...';
        if (uEl) uEl.textContent = 'Memuat...';

        fetch('{{ route("builder.resources.stats") }}')
            .then(res => res.json())
            .then(res => {
                if (res.success && res.data) {
                    if (ssEl) ssEl.textContent = res.data.total_screenshots.toLocaleString() + ' baris';
                    if (uEl) uEl.textContent = res.data.total_users.toLocaleString() + ' user';

                    if (selectEl) {
                        selectEl.innerHTML = '<option value="">Pilih Pengguna...</option>';
                        if (res.data.users && res.data.users.length > 0) {
                            res.data.users.forEach(u => {
                                const opt = document.createElement('option');
                                opt.value = u;
                                opt.textContent = u;
                                if (preselectedUser && preselectedUser.toLowerCase() === u.toLowerCase()) {
                                    opt.selected = true;
                                }
                                selectEl.appendChild(opt);
                            });
                        }

                        if (preselectedUser) {
                            const radioUser = document.getElementById('radio-user');
                            if (radioUser) {
                                radioUser.checked = true;
                                toggleUserSelect(true);
                            }
                        }
                    }
                } else {
                    if (ssEl) ssEl.textContent = 'Gagal memuat';
                    if (uEl) uEl.textContent = 'Gagal memuat';
                }
            })
            .catch(() => {
                if (ssEl) ssEl.textContent = 'Gagal memuat';
                if (uEl) uEl.textContent = 'Gagal memuat';
            });
    }

    function confirmSubmitCleanup(e) {
        clearCleanupError();
        const checkedRadio = document.querySelector('input[name="action"]:checked');
        const action = checkedRadio ? checkedRadio.value : '';
        let warning = 'Apakah Anda yakin ingin melakukan pembersihan ini? Data yang dihapus tidak dapat dipulihkan.';

        if (action === 'all') {
            warning = 'PERINGATAN: Anda akan menghapus SELURUH screenshot, file storage, dan semua pengguna di Supabase! Lanjutkan?';
        } else if (action === 'screenshots') {
            warning = 'Apakah Anda yakin ingin menghapus SELURUH tangkapan layar dan file di Supabase Storage?';
        } else if (action === 'users') {
            warning = 'Apakah Anda yakin ingin menghapus SEMUA profil pengguna?';
        } else if (action === 'user') {
            const selectEl = document.getElementById('user-select');
            const u = selectEl ? selectEl.value : '';
            if (!u) {
                showCleanupError('Silakan pilih nama pengguna terlebih dahulu.');
                if (selectEl) selectEl.focus();
                e.preventDefault();
                return false;
            }
            warning = `Apakah Anda yakin ingin menghapus seluruh data dan screenshot milik user "${u}"?`;
        }

        if (!confirm(warning)) {
            e.preventDefault();
            return false;
        }

        const btn = document.getElementById('submit-cleanup-btn');
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Sedang memproses...';
        }
        return true;
    }

    (function() {
        const modal = document.getElementById('cleanupModal');
        if (!modal) return;

        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeCleanupModal();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (!isCleanupModalOpen()) return;

            if (e.key === 'Escape') {
                e.preventDefault();
                closeCleanupModal();
                return;
            }

            if (e.key === 'Tab') {
                const focusables = Array.from(
                    modal.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')
                ).filter(el => el.offsetParent !== null);

                if (focusables.length === 0) return;
                const first = focusables[0];
                const last = focusables[focusables.length - 1];

                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
        });
    })();
</script>
