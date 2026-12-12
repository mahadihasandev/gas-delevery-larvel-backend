@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'required' => false,
    'prefix' => null,
    'suffix' => null,
    'id' => null,
])

@php
    $dotName = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $inputId = $id ?? str_replace('.', '_', $dotName);
    $resolvedValue = old($dotName, $value);
    $hasError = $errors->has($dotName);
@endphp

<div>
    @if($label)
        <label for="{{ $inputId }}" class="block text-sm font-medium text-[#0F2942] mb-1.5">
            {{ $label }}
            @if($required)
                <span class="text-[#E65100]" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="relative flex items-center">
        @if($prefix)
            <span class="inline-flex items-center px-3 py-2 text-sm font-medium text-slate-500 bg-slate-50 border border-r-0 border-slate-300 rounded-l-xl">
                {{ $prefix }}
            </span>
        @endif

        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ $type === 'password' ? '' : $resolvedValue }}"
            @if($required) required @endif
            {{ $attributes->merge([
                'class' => 'block w-full text-sm text-[#0F2942] bg-white border transition px-3.5 py-2 placeholder:text-slate-400 focus:outline-none focus:ring-2 ' .
                    ($prefix ? 'rounded-r-xl ' : ($suffix ? 'rounded-l-xl ' : 'rounded-xl ')) .
                    ($hasError
                        ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20'
                        : 'border-slate-300 focus:border-[#E65100] focus:ring-[#E65100]/20'),
            ]) }}
        />

        @if($suffix)
            <span class="inline-flex items-center px-3 py-2 text-sm font-medium text-slate-500 bg-slate-50 border border-l-0 border-slate-300 rounded-r-xl">
                {{ $suffix }}
            </span>
        @endif
    </div>

    @if($hint && ! $hasError)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @if($hasError)
        <p class="mt-1 text-xs font-medium text-rose-600">{{ $errors->first($dotName) }}</p>
    @endif
</div>
