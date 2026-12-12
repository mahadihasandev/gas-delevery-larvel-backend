@props([
    'name',
    'label' => null,
    'value' => null,
    'rows' => 3,
    'hint' => null,
    'required' => false,
    'id' => null,
])

@php
    $dotName = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $textareaId = $id ?? str_replace('.', '_', $dotName);
    $resolvedValue = old($dotName, $value);
    $hasError = $errors->has($dotName);
@endphp

<div>
    @if($label)
        <label for="{{ $textareaId }}" class="block text-sm font-medium text-[#0F2942] mb-1.5">
            {{ $label }}
            @if($required)
                <span class="text-[#E65100]" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <textarea
        id="{{ $textareaId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if($required) required @endif
        {{ $attributes->merge([
            'class' => 'block w-full rounded-xl text-sm text-[#0F2942] bg-white border transition px-3.5 py-2 placeholder:text-slate-400 focus:outline-none focus:ring-2 ' .
                ($hasError
                    ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20'
                    : 'border-slate-300 focus:border-[#E65100] focus:ring-[#E65100]/20'),
        ]) }}
    >{{ $resolvedValue }}</textarea>

    @if($hint && ! $hasError)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @if($hasError)
        <p class="mt-1 text-xs font-medium text-rose-600">{{ $errors->first($dotName) }}</p>
    @endif
</div>
