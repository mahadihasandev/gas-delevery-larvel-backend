@props([
    'enum' => null,
    'color' => 'slate',
    'dot' => false,
    'size' => 'sm',
])

@php
    $resolvedColor = $enum && method_exists($enum, 'color') ? $enum->color() : $color;
    $label = $enum && method_exists($enum, 'label') ? $enum->label() : null;

    [$pillClass, $dotClass] = match ($resolvedColor) {
        'amber' => ['bg-amber-50 text-amber-800 ring-amber-600/20', 'bg-amber-500'],
        'sky' => ['bg-sky-50 text-sky-800 ring-sky-600/20', 'bg-sky-500'],
        'violet' => ['bg-violet-50 text-violet-800 ring-violet-600/20', 'bg-violet-500'],
        'emerald' => ['bg-emerald-50 text-emerald-800 ring-emerald-600/20', 'bg-emerald-500'],
        'rose' => ['bg-rose-50 text-rose-800 ring-rose-600/20', 'bg-rose-500'],
        'orange' => ['bg-orange-50 text-[#BF360C] ring-[#E65100]/25', 'bg-[#E65100]'],
        'navy' => ['bg-slate-100 text-[#0F2942] ring-[#0F2942]/20', 'bg-[#0F2942]'],
        default => ['bg-slate-100 text-slate-700 ring-slate-500/20', 'bg-slate-400'],
    };

    $sizeClass = match ($size) {
        'xs' => 'px-2 py-0.5 text-[11px]',
        'md' => 'px-3 py-1 text-xs',
        default => 'px-2.5 py-0.5 text-xs',
    };
@endphp

<span {{ $attributes->merge([
    'class' => "inline-flex items-center gap-1.5 rounded-full font-medium ring-1 ring-inset whitespace-nowrap {$pillClass} {$sizeClass}",
]) }}>
    @if($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }}" aria-hidden="true"></span>
    @endif
    {{ $label ?? $slot }}
</span>
