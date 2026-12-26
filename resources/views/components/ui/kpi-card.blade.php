@props([
    'label',
    'value',
    'hint' => null,
    'tone' => 'neutral',
    'href' => null,
])

@php
    $dotColor = match ($tone) {
        'emerald' => 'bg-emerald-500',
        'amber' => 'bg-amber-500',
        'rose' => 'bg-rose-500',
        'sky' => 'bg-sky-500',
        default => 'bg-slate-400',
    };

    $valueColor = match ($tone) {
        'rose' => 'text-rose-600',
        'emerald' => 'text-emerald-700',
        default => 'text-slate-900',
    };

    $tag = $href ? 'a' : 'div';
    $wrapperClasses = 'group block rounded-xl border border-slate-200/80 bg-white px-5 py-4 shadow-[0_1px_2px_0_rgba(15,23,42,0.03)] transition-colors'
        .($href ? ' hover:border-slate-300 hover:bg-slate-50/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900' : '');
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" wire:navigate @endif {{ $attributes->merge(['class' => $wrapperClasses]) }}>
    <div class="flex items-center gap-2">
        <span class="h-1.5 w-1.5 rounded-full {{ $dotColor }}" aria-hidden="true"></span>
        <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
    </div>

    <p class="mt-2.5 text-xl font-semibold tracking-tight tabular-nums sm:text-2xl {{ $valueColor }}">
        {{ $value }}
    </p>

    @if ($hint)
        <p class="mt-1 text-xs text-slate-400">{{ $hint }}</p>
    @endif
</{{ $tag }}>
