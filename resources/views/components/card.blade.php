@props([
    'title' => null,
    'subtitle' => null,
    'padding' => true,
    'hover' => false,
])

<div {{ $attributes->merge([
    'class' => 'bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden ' . ($hover ? 'card-hover' : ''),
]) }}>
    @if($title || isset($actions))
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                @if($title)
                    <h2 class="text-base font-semibold text-[#0F2942] leading-snug">{{ $title }}</h2>
                @endif
                @if($subtitle)
                    <p class="text-xs text-slate-500 mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div @class(['p-5' => $padding])>
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="px-5 py-3 bg-slate-50/70 border-t border-slate-100">
            {{ $footer }}
        </div>
    @endisset
</div>
