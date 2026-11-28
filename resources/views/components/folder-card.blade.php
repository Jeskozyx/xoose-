{{--
    ==========================================================================
    Komponen Kartu Folder User Supabase
    Path: resources/views/components/folder-card.blade.php
    Pemakaian di Blade: <x-folder-card :folder="$folder" />
    ==========================================================================
--}}

@props([
    'folder',
    'theme' => null,
])

@php
    $accentStyles = [
        'lavender' => 'bg-[#ECF7F1] text-[#0D5636] border-[#C2E3D1]',
        'sky'      => 'bg-[#EEF4FA] text-[#1E4E79] border-[#C8DAEC]',
        'peach'    => 'bg-[#F1F4F8] text-[#27313D] border-[#D5DDE6]',
    ];

    $title = !empty($folder['title']) ? trim((string) $folder['title']) : 'Folder';
    $userKey = strtolower($title);
    $selectedTheme = $theme ?? ($folder['theme'] ?? 'lavender');
    $accentClass = $accentStyles[$selectedTheme] ?? 'bg-[#ECF7F1] text-[#0D5636] border-[#C2E3D1]';
    $itemsCount = (int) ($folder['items'] ?? 0);
    $extra = (int) ($folder['extra'] ?? 0);
    $folderDate = $folder['date'] ?? null;
    $folderStatus = $folder['status'] ?? null;
    $folderUrl = route('folders.index', ['folder' => $title]);

    $subLabel = 'Folder pengguna LoveYou';
    if (!empty($folderDate)) {
        $subLabel = 'Tercatat ' . $folderDate;
    } elseif (!empty($folderStatus) && !in_array(strtolower((string) $folderStatus), ['yes', 'active'], true)) {
        $subLabel = ucfirst((string) $folderStatus);
    }
@endphp

<a
    href="{{ $folderUrl }}"
    class="folder-card dashboard-card-interactive group flex flex-col justify-between min-h-[132px] rounded-2xl border border-[#E2E7EE] bg-white p-4 sm:p-5 shadow-[0_1px_2px_rgba(17,22,28,0.03)] hover:border-[#146C43]/65 hover:shadow-[0_10px_24px_-14px_rgba(17,22,28,0.18)] select-none text-inherit no-underline"
    data-searchable="folder"
    data-title="{{ $userKey }}"
    data-user="{{ $userKey }}"
    data-items="{{ $itemsCount }}"
    data-url="{{ $folderUrl }}"
>
    {{-- Header: Ikon Folder + Nama Pengguna + Indikator Arah --}}
    <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl border shrink-0 {{ $accentClass }}" aria-hidden="true">
                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                </svg>
            </span>

            <div class="min-w-0">
                <h3 class="text-[14.5px] font-semibold text-[#11161C] tracking-[-0.01em] truncate group-hover:text-[#146C43] transition-colors">
                    {{ $title }}
                </h3>
                <p class="text-[12px] text-[#525D6B] truncate mt-0.5">
                    {{ $subLabel }}
                </p>
            </div>
        </div>

        <svg class="w-4 h-4 text-[#525D6B] group-hover:text-[#146C43] group-hover:translate-x-0.5 transition-all shrink-0 mt-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M9 18l6-6-6-6"/>
        </svg>
    </div>

    {{-- Footer: Status Sinkronisasi + Jumlah Item --}}
    <div class="mt-4 pt-3 border-t border-[#EDF1F5] flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="folder-sync-dot w-2 h-2 rounded-full shrink-0 {{ $itemsCount > 0 ? 'bg-[#127448]' : 'bg-[#7C8794]' }}" aria-hidden="true"></span>
            <span class="folder-sync-label text-[12px] font-medium truncate {{ $itemsCount > 0 ? 'text-[#0D5636]' : 'text-[#525D6B]' }}">
                {{ $itemsCount > 0 ? 'Tersinkron' : 'Belum ada capture' }}
            </span>
            @if ($extra > 0)
                <span class="inline-flex items-center justify-center px-1.5 py-0.5 rounded-md bg-[#F2F5F8] border border-[#DFE5EC] text-[11px] font-semibold text-[#46505C]">
                    +{{ $extra }}
                </span>
            @endif
        </div>

        <span class="folder-items-count inline-flex items-center px-2.5 py-1 rounded-lg text-[12px] font-semibold tabular-nums shrink-0 transition-colors {{ $itemsCount > 0 ? 'bg-[#ECF7F1] text-[#0D5636]' : 'bg-[#F2F5F8] text-[#46505C]' }}" data-user="{{ $userKey }}">
            {{ $itemsCount }} items
        </span>
    </div>
</a>
