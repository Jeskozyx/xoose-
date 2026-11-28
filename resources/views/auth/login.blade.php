<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Login - Xoose Control Plane</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-[#F5F7F9] text-[#11161C] font-sans antialiased flex flex-col">
    <a href="#main-content" class="skip-link">Lewati ke formulir login</a>

    <main id="main-content" tabindex="-1" class="flex-1 flex flex-col items-center justify-center px-4 sm:px-6 py-6 sm:py-10 focus:outline-none">
        <div class="w-full max-w-[880px] rounded-2xl border border-[#E2E7EE] bg-white shadow-[0_14px_34px_-18px_rgba(17,22,28,0.14)] overflow-hidden grid grid-cols-1 lg:grid-cols-12">

            {{-- Emerald Studio Brand Identity Panel --}}
            <section
                aria-label="Informasi Xoose Control Plane"
                class="lg:col-span-5 bg-gradient-to-br from-[#0B4A2E] via-[#136942] to-[#17774B] p-6 sm:p-8 text-white flex flex-col justify-between gap-6"
            >
                <div class="space-y-6">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-xl bg-[#11161C] text-white flex items-center justify-center shadow-[0_4px_12px_rgba(11,74,46,0.34)] shrink-0">
                            <x-brand-logo dot-color="#34D399" class="w-6 h-6" />
                        </div>
                        <div class="min-w-0">
                            <h1 class="text-[20px] sm:text-[22px] font-bold tracking-[-0.02em] text-white leading-tight">
                                Xoose Control Plane
                            </h1>
                            <p class="text-[12.5px] font-medium text-[#E4F5EC] mt-0.5">
                                Login Admin Pusat Dashboard Web
                            </p>
                        </div>
                    </div>

                    <p class="hidden lg:block text-[13.5px] text-[#E4F5EC] leading-relaxed">
                        Satu ruang kendali terautentikasi untuk mengelola aplikasi LoveYou, perangkat terdaftar, konfigurasi layanan, dan audit sistem.
                    </p>

                    <ul class="hidden lg:space-y-3.5 lg:block text-[13px] text-[#E4F5EC]">
                        <li class="flex items-start gap-2.5">
                            <span class="mt-0.5 inline-flex items-center justify-center w-5 h-5 rounded-md bg-white text-[#0E5636] shrink-0" aria-hidden="true">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </span>
                            <span class="leading-snug">Enrollment perangkat dengan kode akses dan token unik per device.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="mt-0.5 inline-flex items-center justify-center w-5 h-5 rounded-md bg-white text-[#0E5636] shrink-0" aria-hidden="true">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </span>
                            <span class="leading-snug">Kontrol layanan runtime, aturan capture, dan rollback konfigurasi aman.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="mt-0.5 inline-flex items-center justify-center w-5 h-5 rounded-md bg-white text-[#0E5636] shrink-0" aria-hidden="true">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </span>
                            <span class="leading-snug">Pencatatan audit admin dan distribusi rilis paket terverifikasi SHA-256.</span>
                        </li>
                    </ul>
                </div>

                <div class="hidden lg:block pt-5 border-t border-white/15 text-[12px] text-[#DCF2E6] leading-relaxed">
                    Aplikasi Windows LoveYou tidak memiliki login admin dan menggunakan token unik per perangkat yang dapat dicabut sewaktu-waktu dari panel ini.
                </div>
            </section>

            {{-- Form Authentication Panel --}}
            <section aria-labelledby="login-form-heading" class="lg:col-span-7 bg-white p-6 sm:p-8 lg:p-10 flex flex-col justify-center">
                <div>
                    <h2 id="login-form-heading" class="text-[20px] sm:text-[22px] font-bold tracking-[-0.02em] text-[#11161C] leading-tight">
                        Masuk ke Remote Manager
                    </h2>
                    <p class="text-[13.5px] text-[#46505C] mt-1 leading-relaxed">
                        Masukkan email dan kata sandi akun administrator Xoose Anda untuk melanjutkan.
                    </p>
                </div>

                @if (session('success'))
                    <div
                        role="status"
                        class="mt-5 flex items-start gap-2.5 p-3.5 rounded-xl bg-[#ECF7F1] border border-[#A7D9BF] text-[#0D5636] text-[13.5px] leading-snug"
                    >
                        <svg class="w-4 h-4 mt-0.5 shrink-0 text-[#127448]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="16 9 10.5 14.5 8 12"/>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div
                        role="alert"
                        class="mt-5 flex items-start gap-2.5 p-3.5 rounded-xl bg-[#FFF1F4] border border-[#F2B6C6] text-[#8F0F32] text-[13.5px] leading-snug"
                    >
                        <svg class="w-4 h-4 mt-0.5 shrink-0 text-[#B5143E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        <div class="min-w-0">
                            <p class="font-semibold text-[#8F0F32]">Autentikasi gagal</p>
                            <ul class="mt-1 list-disc list-inside space-y-0.5 text-[13px] text-[#8F0F32]">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}" id="admin-login-form" class="mt-6 space-y-4">
                    @csrf

                    <div>
                        <label for="email" class="block text-[13px] font-semibold text-[#11161C] mb-1.5">
                            Email Admin
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="email"
                            placeholder="admin@xoose.local"
                            @error('email') aria-invalid="true" @enderror
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border {{ $errors->has('email') ? 'border-[#C9244F]' : 'border-[#7C8794]' }} bg-white text-[14px] text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 transition-colors"
                        >
                    </div>

                    <div>
                        <label for="password" class="block text-[13px] font-semibold text-[#11161C] mb-1.5">
                            Kata Sandi
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                @error('password') aria-invalid="true" @enderror
                                class="w-full min-h-[44px] pl-3.5 pr-12 py-2.5 rounded-xl border {{ $errors->has('password') ? 'border-[#C9244F]' : 'border-[#7C8794]' }} bg-white text-[14px] text-[#11161C] placeholder-[#525D6B] focus:border-[#146C43] focus:outline-none focus:ring-2 focus:ring-[#146C43]/15 transition-colors"
                            >
                            <button
                                type="button"
                                id="toggle-password-visibility"
                                aria-label="Tampilkan kata sandi"
                                aria-pressed="false"
                                class="absolute inset-y-0 right-0 inline-flex items-center justify-center w-11 min-h-[44px] rounded-r-xl text-[#46505C] hover:text-[#11161C] transition-colors"
                            >
                                <svg id="icon-eye-open" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg id="icon-eye-off" class="w-4 h-4 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                                    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                    <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
                                    <line x1="1" y1="1" x2="23" y2="23"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                        <label for="remember" class="inline-flex items-center gap-2.5 min-h-[44px] text-[13px] font-medium text-[#46505C] select-none">
                            <input
                                id="remember"
                                type="checkbox"
                                name="remember"
                                value="1"
                                @checked(old('remember'))
                                class="w-4 h-4 rounded border border-[#7C8794] accent-[#146C43]"
                            >
                            <span>Ingat sesi saya</span>
                        </label>

                        <a
                            href="{{ route('dashboard') }}"
                            class="inline-flex items-center gap-1.5 min-h-[44px] px-2.5 -mr-2.5 rounded-xl text-[13px] font-semibold text-[#146C43] hover:text-[#0E5636] hover:bg-[#ECF7F1] transition-colors"
                        >
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M15 18l-6-6 6-6"/>
                            </svg>
                            <span>Kembali ke Dashboard</span>
                        </a>
                    </div>

                    <button
                        type="submit"
                        id="login-submit-btn"
                        class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] disabled:opacity-60 text-white text-[14px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
                    >
                        Masuk ke Remote Service Manager
                    </button>
                </form>

                <div class="lg:hidden mt-6 pt-5 border-t border-[#EDF1F5] text-[12px] text-[#525D6B] leading-relaxed">
                    Akses kendali perangkat LoveYou hanya tersedia bagi admin terautentikasi di Xoose. Aplikasi Windows LoveYou tidak memiliki login admin dan menggunakan token unik per perangkat yang dapat dicabut sewaktu-waktu.
                </div>
            </section>
        </div>
    </main>

    <footer class="px-4 py-4 text-center text-[12px] text-[#525D6B]">
        Xoose Control Plane - Akses Admin Terpusat
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const passwordInput = document.getElementById('password');
            const toggleBtn = document.getElementById('toggle-password-visibility');
            const eyeOpen = document.getElementById('icon-eye-open');
            const eyeOff = document.getElementById('icon-eye-off');

            if (passwordInput && toggleBtn) {
                toggleBtn.addEventListener('click', () => {
                    const isHidden = passwordInput.type === 'password';
                    passwordInput.type = isHidden ? 'text' : 'password';
                    toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                    toggleBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                    if (eyeOpen) eyeOpen.classList.toggle('hidden', isHidden);
                    if (eyeOff) eyeOff.classList.toggle('hidden', !isHidden);
                });
            }
        });
    </script>
</body>
</html>
