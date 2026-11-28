{{--
    ==========================================================================
    Komponen Sidebar Navigasi Xoose
    Path: resources/views/components/sidebar.blade.php
    Pemakaian di Blade: <x-sidebar active-key="dashboard" />
    ==========================================================================
--}}

@props([
    'activeKey' => null,
])

@php
    /**
     * Tentukan menu aktif secara otomatis jika belum diset eksplisit.
     */
    if (empty($activeKey) || ($activeKey === 'dashboard' && !request()->routeIs('dashboard') && !request()->is('/') && !request()->is('dashboard'))) {
        if (request()->routeIs('remote.apps.*') || request()->is('remote/apps*')) {
            $activeKey = 'remote.apps';
        } elseif (request()->routeIs('remote.devices.*') || request()->routeIs('remote.services.*') || request()->is('remote/devices*')) {
            $activeKey = 'remote.devices';
        } elseif (request()->routeIs('remote.capture-rules.*') || request()->is('remote/capture-rules*')) {
            $activeKey = 'remote.capture-rules';
        } elseif (request()->routeIs('remote.configs.*') || request()->is('remote/configs*')) {
            $activeKey = 'remote.configs';
        } elseif (request()->routeIs('remote.commands.*') || request()->is('remote/commands*')) {
            $activeKey = 'remote.commands';
        } elseif (request()->routeIs('remote.logs.*') || request()->is('remote/logs*')) {
            $activeKey = 'remote.logs';
        } elseif (request()->routeIs('remote.releases.*') || request()->is('remote/releases*')) {
            $activeKey = 'remote.releases';
        } elseif (request()->routeIs('builder.*') || request()->is('builder*')) {
            $activeKey = 'builder';
        } elseif (request()->routeIs('folders.*') || request()->is('folders*')) {
            $activeKey = 'folders';
        } else {
            $activeKey = 'dashboard';
        }
    }

    /**
     * Helper aman untuk mengambil URL route.
     */
    $resolveUrl = function (string $routeName, string $fallbackUrl): string {
        return \Illuminate\Support\Facades\Route::has($routeName)
            ? route($routeName)
            : url($fallbackUrl);
    };

    /**
     * Menu Utama Workspace Xoose.
     */
    $workspaceItems = [
        [
            'key'   => 'dashboard',
            'label' => 'Dashboard',
            'icon'  => 'dashboard',
            'url'   => $resolveUrl('dashboard', '/'),
        ],
        [
            'key'   => 'folders',
            'label' => 'Folders',
            'icon'  => 'folders',
            'url'   => $resolveUrl('folders.index', '/folders'),
        ],
        [
            'key'   => 'builder',
            'label' => 'App Builder',
            'icon'  => 'builder',
            'url'   => $resolveUrl('builder.projects.index', '/builder/projects'),
        ],
    ];

    /**
     * Menu Remote Control Plane (/remote/*).
     */
    $remoteItems = [
        [
            'key'   => 'remote.apps',
            'label' => 'Applications',
            'icon'  => 'apps',
            'url'   => $resolveUrl('remote.apps.index', '/remote/apps'),
        ],
        [
            'key'   => 'remote.devices',
            'label' => 'Devices',
            'icon'  => 'devices',
            'url'   => $resolveUrl('remote.devices.index', '/remote/devices'),
        ],
        [
            'key'         => 'remote.capture-rules',
            'label'       => 'Capture Rules',
            'icon'        => 'capture',
            'url'         => $resolveUrl('remote.capture-rules.index', '/remote/capture-rules'),
            'badge'       => config('remote-control.capture_rules_enabled', false) ? null : 'Beta',
            'badge_color' => 'amber',
        ],
        [
            'key'   => 'remote.configs',
            'label' => 'Service Config',
            'icon'  => 'configs',
            'url'   => $resolveUrl('remote.configs.index', '/remote/configs'),
        ],
        [
            'key'   => 'remote.commands',
            'label' => 'Commands',
            'icon'  => 'commands',
            'url'   => $resolveUrl('remote.commands.index', '/remote/commands'),
        ],
        [
            'key'   => 'remote.logs',
            'label' => 'Logs & Audit',
            'icon'  => 'logs',
            'url'   => $resolveUrl('remote.logs.index', '/remote/logs'),
        ],
        [
            'key'   => 'remote.releases',
            'label' => 'Releases',
            'icon'  => 'releases',
            'url'   => $resolveUrl('remote.releases.index', '/remote/releases'),
        ],
    ];

    $isRemoteActive = collect($remoteItems)->contains(fn ($item) => $item['key'] === $activeKey);

    $userInitials = 'AD';
    if (auth()->check()) {
        $parts = preg_split('/\s+/', trim((string) auth()->user()->name)) ?: [];
        $initials = collect($parts)->filter()->take(2)->map(fn ($part) => strtoupper(substr($part, 0, 1)))->implode('');
        if ($initials !== '') {
            $userInitials = $initials;
        }
    }
@endphp

{{-- Overlay gelap khusus layar mobile saat sidebar dibuka --}}
<div
    id="sidebar-overlay"
    class="fixed inset-0 bg-[#11161C]/35 backdrop-blur-[2px] z-30 hidden lg:hidden transition-opacity"
    aria-hidden="true"
></div>

<aside
    id="app-sidebar"
    class="fixed lg:sticky top-0 left-0 z-40 h-dvh w-[268px] shrink-0 bg-[#F1F4F7] border-r border-[#E2E7EE] flex flex-col select-none -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-out"
    aria-label="Navigasi utama Xoose"
>
    {{-- Header Branding Xoose --}}
    <div class="flex items-center justify-between gap-2 px-4 pt-5 pb-4 shrink-0">
        <a href="{{ $resolveUrl('dashboard', '/') }}" class="inline-flex items-center gap-3 group min-w-0 rounded-xl p-1 -ml-1">
            <div class="relative flex items-center justify-center w-9 h-9 rounded-xl bg-[#11161C] text-white shadow-[0_2px_6px_rgba(17,22,28,0.16)] group-hover:bg-[#146C43] transition-colors duration-200 shrink-0">
                <x-brand-logo dot-color="#34D399" class="w-[21px] h-[21px] transition-transform duration-200 group-hover:scale-105" />
            </div>
            <div class="min-w-0">
                <div class="text-[16px] font-bold tracking-tight text-[#11161C] leading-none">
                    {{ config('app.name', 'Xoose') }}
                </div>
                <div class="text-[12px] font-medium text-[#525D6B] mt-1 leading-none truncate">
                    Control Plane
                </div>
            </div>
        </a>

        <div class="flex items-center gap-1 shrink-0">
            {{-- Tombol Collapse Sidebar di Desktop --}}
            <button
                type="button"
                data-sidebar-toggle
                class="hidden lg:inline-flex items-center justify-center w-9 h-9 rounded-xl text-[#46505C] hover:text-[#11161C] hover:bg-[#E4EAF0] transition-colors"
                aria-label="Sembunyikan sidebar"
                aria-controls="app-sidebar"
                aria-expanded="true"
                title="Sembunyikan sidebar (Ctrl+B)"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="16" rx="2.5"/>
                    <line x1="9" y1="4" x2="9" y2="20"/>
                </svg>
            </button>

            {{-- Tombol Tutup Sidebar di Mobile (44px tap target) --}}
            <button
                type="button"
                id="sidebar-close-btn"
                class="lg:hidden inline-flex items-center justify-center w-11 h-11 rounded-xl border border-[#7C8794] bg-white text-[#11161C] hover:bg-[#F6F8FA] transition-colors"
                aria-label="Tutup menu navigasi"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6L6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Daftar Menu Navigasi (Scrollable Area) --}}
    <nav class="flex-1 overflow-y-auto sidebar-scroll px-3.5 pb-4 space-y-5" aria-label="Menu utama">
        {{-- Section 1: Workspace --}}
        <div>
            <div class="px-2.5 mb-2 flex items-center justify-between">
                <span class="text-[11.5px] font-semibold text-[#46505C]">
                    Workspace
                </span>
            </div>

            <div class="space-y-1">
                @foreach ($workspaceItems as $item)
                    @php
                        $isActive = $item['key'] === $activeKey;
                    @endphp
                    <a
                        href="{{ $item['url'] }}"
                        @if ($isActive) aria-current="page" @endif
                        class="group relative flex items-center gap-3 min-h-[44px] lg:min-h-[40px] px-3 py-2 rounded-xl text-[13.5px] transition-all duration-150 {{ $isActive ? 'bg-white text-[#11161C] font-semibold shadow-active-pill ring-1 ring-[#D5DCE5]' : 'text-[#38424D] font-medium hover:text-[#11161C] hover:bg-[#E4EAF0]' }}"
                    >
                        @if ($isActive)
                            <span class="absolute left-0 top-1/2 -translate-y-1/2 w-[3.5px] h-5 rounded-r-full bg-[#146C43]" aria-hidden="true"></span>
                        @endif

                        <span class="w-[18px] h-[18px] flex items-center justify-center shrink-0 transition-colors {{ $isActive ? 'text-[#146C43]' : 'text-[#525D6B] group-hover:text-[#11161C]' }}" aria-hidden="true">
                            @switch($item['icon'])
                                @case('dashboard')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="3" y="3" width="7" height="7" rx="1.8"/>
                                        <rect x="14" y="3" width="7" height="7" rx="1.8"/>
                                        <rect x="3" y="14" width="7" height="7" rx="1.8"/>
                                        <rect x="14" y="14" width="7" height="7" rx="1.8"/>
                                    </svg>
                                    @break

                                @case('folders')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                                    </svg>
                                    @break

                                @case('builder')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                                        <line x1="12" y1="22.08" x2="12" y2="12"/>
                                    </svg>
                                    @break
                            @endswitch
                        </span>

                        <span class="truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="mx-2 border-t border-[#DFE5EC]"></div>

        {{-- Section 2: Remote Control Plane (Collapsible, Expanded by Default) --}}
        <div class="sidebar-group is-expanded" data-group="remote" data-active-group="{{ $isRemoteActive ? 'true' : 'false' }}">
            <button
                type="button"
                class="sidebar-toggle w-full flex items-center justify-between min-h-[44px] lg:min-h-[36px] px-2.5 py-1.5 mb-1 rounded-xl text-[11.5px] font-semibold text-[#46505C] hover:text-[#11161C] hover:bg-[#E4EAF0]/80 transition-colors"
                aria-expanded="true"
                aria-controls="sidebar-remote-submenu"
            >
                <span class="inline-flex items-center gap-2">
                    <span>Remote Manager</span>
                    @auth
                        <span class="w-2 h-2 rounded-full bg-[#127448]" title="Sesi admin aktif" aria-hidden="true"></span>
                        <span class="sr-only">Sesi admin aktif</span>
                    @else
                        <span class="inline-flex items-center text-[#525D6B]" title="Memerlukan login admin">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                            <span class="sr-only">Memerlukan login admin</span>
                        </span>
                    @endauth
                </span>

                <svg class="chevron-icon w-4 h-4 text-[#525D6B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 9L12 15L18 9"/>
                </svg>
            </button>

            <div id="sidebar-remote-submenu" class="submenu-panel is-open">
                <div class="submenu-inner">
                    <ul class="space-y-1 pt-0.5">
                        @foreach ($remoteItems as $item)
                            @php
                                $isActive = $item['key'] === $activeKey;
                                $badgeColorClass = match($item['badge_color'] ?? '') {
                                    'amber' => 'bg-[#FEF7E6] text-[#8A4B08] border border-[#E7C87E]',
                                    'mint'  => 'bg-[#ECF7F1] text-[#0D5636] border border-[#A7D9BF]',
                                    default => 'bg-[#E4EAF0] text-[#11161C]',
                                };
                            @endphp

                            <li>
                                <a
                                    href="{{ $item['url'] }}"
                                    @if ($isActive) aria-current="page" @endif
                                    class="group relative flex items-center justify-between gap-2 min-h-[44px] lg:min-h-[40px] px-3 py-2 rounded-xl text-[13.5px] transition-all duration-150 {{ $isActive ? 'bg-white text-[#11161C] font-semibold shadow-active-pill ring-1 ring-[#D5DCE5]' : 'text-[#38424D] font-medium hover:text-[#11161C] hover:bg-[#E4EAF0]' }}"
                                >
                                    @if ($isActive)
                                        <span class="absolute left-0 top-1/2 -translate-y-1/2 w-[3.5px] h-5 rounded-r-full bg-[#146C43]" aria-hidden="true"></span>
                                    @endif

                                    <span class="flex items-center gap-3 min-w-0">
                                        <span class="w-[18px] h-[18px] flex items-center justify-center shrink-0 transition-colors {{ $isActive ? 'text-[#146C43]' : 'text-[#525D6B] group-hover:text-[#11161C]' }}" aria-hidden="true">
                                            @switch($item['icon'])
                                                @case('apps')
                                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <polygon points="12 2 2 7 12 12 22 7 12 2"/>
                                                        <polyline points="2 17 12 22 22 17"/>
                                                        <polyline points="2 12 12 17 22 12"/>
                                                    </svg>
                                                    @break

                                                @case('devices')
                                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <rect x="2" y="3" width="20" height="14" rx="2.5"/>
                                                        <line x1="8" y1="21" x2="16" y2="21"/>
                                                        <line x1="12" y1="17" x2="12" y2="21"/>
                                                    </svg>
                                                    @break

                                                @case('capture')
                                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M3 7V5a2 2 0 0 1 2-2h2"/>
                                                        <path d="M17 3h2a2 2 0 0 1 2 2v2"/>
                                                        <path d="M21 17v2a2 2 0 0 1-2 2h-2"/>
                                                        <path d="M7 21H5a2 2 0 0 1-2-2v-2"/>
                                                        <circle cx="12" cy="12" r="3"/>
                                                    </svg>
                                                    @break

                                                @case('configs')
                                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <line x1="4" y1="21" x2="4" y2="14"/>
                                                        <line x1="4" y1="10" x2="4" y2="3"/>
                                                        <line x1="12" y1="21" x2="12" y2="12"/>
                                                        <line x1="12" y1="8" x2="12" y2="3"/>
                                                        <line x1="20" y1="21" x2="20" y2="16"/>
                                                        <line x1="20" y1="12" x2="20" y2="3"/>
                                                        <line x1="1" y1="14" x2="7" y2="14"/>
                                                        <line x1="9" y1="8" x2="15" y2="8"/>
                                                        <line x1="17" y1="16" x2="23" y2="16"/>
                                                    </svg>
                                                    @break

                                                @case('commands')
                                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <polyline points="4 17 10 11 4 5"/>
                                                        <line x1="12" y1="19" x2="20" y2="19"/>
                                                    </svg>
                                                    @break

                                                @case('logs')
                                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                                        <polyline points="14 2 14 8 20 8"/>
                                                        <line x1="16" y1="13" x2="8" y2="13"/>
                                                        <line x1="16" y1="17" x2="8" y2="17"/>
                                                    </svg>
                                                    @break

                                                @case('releases')
                                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                                                        <line x1="7" y1="7" x2="7.01" y2="7"/>
                                                    </svg>
                                                    @break
                                            @endswitch
                                        </span>
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </span>

                                    @if (!empty($item['badge']))
                                        <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-lg text-[10.5px] font-semibold leading-none shrink-0 {{ $badgeColorClass }}">
                                            {{ $item['badge'] }}
                                        </span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    {{-- Admin Session Footer --}}
    <div class="p-3.5 pt-3 border-t border-[#DFE5EC] shrink-0 bg-[#F1F4F7]">
        @auth
            <div class="flex items-center justify-between gap-2.5 p-2.5 rounded-2xl bg-white border border-[#DFE5EC] shadow-[0_1px_3px_rgba(17,22,28,0.05)]">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="relative flex items-center justify-center w-9 h-9 rounded-xl bg-[#146C43] text-white text-[11.5px] font-bold tracking-wide shrink-0" aria-hidden="true">
                        {{ $userInitials }}
                        <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-[#127448] ring-2 ring-white"></span>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[13px] font-semibold text-[#11161C] truncate leading-tight">
                            {{ auth()->user()->name }}
                        </div>
                        <div class="text-[11.5px] text-[#525D6B] truncate leading-tight mt-0.5">
                            {{ auth()->user()->email }}
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center w-11 h-11 lg:w-9 lg:h-9 rounded-xl text-[#46505C] hover:text-[#B5143E] hover:bg-[#FFF1F4] transition-colors"
                        title="Keluar sesi admin"
                        aria-label="Keluar dari sesi admin"
                    >
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                    </button>
                </form>
            </div>
        @else
            <a
                href="{{ $resolveUrl('login', '/login') }}"
                class="flex items-center justify-center gap-2 w-full min-h-[44px] px-3.5 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13px] font-semibold shadow-[0_2px_8px_-2px_rgba(20,108,67,0.32)] transition-colors"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <span>Masuk Admin Control Plane</span>
            </a>
        @endauth
    </div>
</aside>
