@props([
    'label',
    'value' => '0',
    'rawValue' => null,
    'isMoney' => false,
    'hideable' => false,
    'hint' => null,
    'href' => null,
    'tone' => 'navy',
])

@php
    $toneClasses = match ($tone) {
        'orange' => 'bg-orange-50 text-[#E65100] ring-orange-200/60',
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/60',
        'amber' => 'bg-amber-50 text-amber-700 ring-amber-200/60',
        'rose' => 'bg-rose-50 text-rose-700 ring-rose-200/60',
        'sky' => 'bg-sky-50 text-sky-700 ring-sky-200/60',
        default => 'bg-slate-100 text-[#0F2942] ring-slate-200/60',
    };
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if($href) href="{{ $href }}" @endif
    {{ $attributes->merge([
        'class' => 'block bg-white rounded-xl border border-slate-200/80 shadow-xs p-5 card-hover ' . ($href ? 'focus:outline-none focus:ring-2 focus:ring-[#E65100]/40' : ''),
    ]) }}
>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ $label }}</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-[#0F2942] tabular-nums">
                @if($hideable)
                    <span x-show="!hideAmounts">
                        @if($rawValue !== null)
                            <span
                                x-data="countUp({{ (float) $rawValue }}, {{ $isMoney ? 'true' : 'false' }}, '{{ config('gasdelivery.currency_symbol', '৳') }}')"
                                x-text="display"
                            >{{ $value }}</span>
                        @else
                            {{ $value }}
                        @endif
                    </span>
                    <span x-show="hideAmounts" x-cloak class="tracking-widest text-slate-400">
                        {{ config('gasdelivery.currency_symbol', '৳') }} •••••
                    </span>
                @elseif($rawValue !== null)
                    <span
                        x-data="countUp({{ (float) $rawValue }}, {{ $isMoney ? 'true' : 'false' }}, '{{ config('gasdelivery.currency_symbol', '৳') }}')"
                        x-text="display"
                    >{{ $value }}</span>
                @else
                    {{ $value }}
                @endif
            </p>
            @if($hint)
                <p class="mt-1.5 text-xs text-slate-500 truncate">{{ $hint }}</p>
            @endif
        </div>
        @isset($icon)
            <div class="shrink-0 w-10 h-10 rounded-xl flex items-center justify-center ring-1 {{ $toneClasses }}">
                {{ $icon }}
            </div>
        @endisset
    </div>
</{{ $tag }}>
