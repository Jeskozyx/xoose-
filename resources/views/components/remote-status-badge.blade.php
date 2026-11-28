@props(['status' => 'Unknown'])

@php
    $normalized = strtolower(trim((string) $status));

    $styles = match ($normalized) {
        'online', 'running', 'succeeded', 'active', 'built', 'success', 'yes' => 'bg-[#ECF7F1] text-[#0D5636] border-[#A7D9BF]',
        'paused', 'pending', 'delivered', 'acknowledged', 'building', 'warning', 'beta' => 'bg-[#FEF7E6] text-[#8A4B08] border-[#E7C87E]',
        'failed', 'revoked', 'expired', 'error', 'critical', 'danger' => 'bg-[#FFF1F4] text-[#B5143E] border-[#F2B6C6]',
        'info' => 'bg-[#EEF4FA] text-[#1E4E79] border-[#C8DAEC]',
        'offline', 'stopped', 'cancelled', 'idle', 'inactive', 'used', 'draft' => 'bg-[#F2F5F8] text-[#46505C] border-[#D8E0E9]',
        default => 'bg-[#F2F5F8] text-[#46505C] border-[#D8E0E9]',
    };

    $dotColor = match ($normalized) {
        'online', 'running', 'succeeded', 'active', 'built', 'success', 'yes' => 'bg-[#127448]',
        'paused', 'pending', 'delivered', 'acknowledged', 'building', 'warning', 'beta' => 'bg-[#A65F0A]',
        'failed', 'revoked', 'expired', 'error', 'critical', 'danger' => 'bg-[#B5143E]',
        'info' => 'bg-[#1E4E79]',
        default => 'bg-[#525D6B]',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold border {$styles}"]) }}>
    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dotColor }}" aria-hidden="true"></span>
    <span>{{ $status }}</span>
</span>
