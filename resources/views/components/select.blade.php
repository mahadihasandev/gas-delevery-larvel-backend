@props([
    'name',
    'label' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'hint' => null,
    'required' => false,
    'id' => null,
])

@php
    $dotName = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $selectId = $id ?? str_replace('.', '_', $dotName);
    $resolvedValue = old($dotName, $selected);
    $hasError = $errors->has($dotName);
@endphp

<div>
    @if($label)
        <label for="{{ $selectId }}" class="block text-sm font-medium text-[#0F2942] mb-1.5">
            {{ $label }}
            @if($required)
                <span class="text-[#E65100]" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        @if($required) required @endif
        {{ $attributes->merge([
            'class' => 'block w-full rounded-xl text-sm text-[#0F2942] bg-white border transition px-3.5 py-2 focus:outline-none focus:ring-2 ' .
                ($hasError
                    ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20'
                    : 'border-slate-300 focus:border-[#E65100] focus:ring-[#E65100]/20'),
        ]) }}
    >
        @if($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif

        @foreach($options as $optValue => $optLabel)
            <option value="{{ $optValue }}" @selected((string) $resolvedValue === (string) $optValue)>
                {{ $optLabel }}
            </option>
        @endforeach

        {{ $slot }}
    </select>

    @if($hint && ! $hasError)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @if($hasError)
        <p class="mt-1 text-xs font-medium text-rose-600">{{ $errors->first($dotName) }}</p>
    @endif
</div>
