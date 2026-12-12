@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $variantClass = match ($variant) {
        'primary' => 'bg-[#E65100] hover:bg-[#BF360C] text-white shadow-xs focus-visible:ring-[#E65100]',
        'secondary' => 'bg-[#0F2942] hover:bg-[#163859] text-white shadow-xs focus-visible:ring-[#0F2942]',
        'outline' => 'bg-white hover:bg-slate-50 text-[#0F2942] border border-slate-300 shadow-xs focus-visible:ring-slate-400',
        'ghost' => 'bg-transparent hover:bg-slate-100 text-slate-700 focus-visible:ring-slate-400',
        'danger' => 'bg-rose-600 hover:bg-rose-700 text-white shadow-xs focus-visible:ring-rose-600',
        'success' => 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs focus-visible:ring-emerald-600',
        default => 'bg-[#E65100] hover:bg-[#BF360C] text-white shadow-xs focus-visible:ring-[#E65100]',
    };

    $sizeClass = match ($size) {
        'xs' => 'px-2.5 py-1 text-xs rounded-lg gap-1',
        'sm' => 'px-3 py-1.5 text-xs rounded-lg gap-1.5',
        'lg' => 'px-5 py-2.5 text-sm rounded-xl gap-2',
        default => 'px-4 py-2 text-sm rounded-xl gap-2',
    };

    $baseClass = "inline-flex items-center justify-center font-semibold transition duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer {$variantClass} {$sizeClass}";
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $baseClass]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $baseClass]) }}>
        {{ $slot }}
    </button>
@endif
