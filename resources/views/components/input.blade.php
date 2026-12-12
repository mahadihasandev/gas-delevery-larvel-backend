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
    $isPassword = $type === 'password';
@endphp

<div @if($isPassword) x-data="{ showPassword: false }" @endif>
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
            @if($isPassword) :type="showPassword ? 'text' : 'password'" @endif
            value="{{ $isPassword ? '' : $resolvedValue }}"
            @if($required) required @endif
            {{ $attributes->merge([
                'class' => 'block w-full text-sm text-[#0F2942] bg-white border transition py-2 placeholder:text-slate-400 focus:outline-none focus:ring-2 ' .
                    ($isPassword ? 'pl-3.5 pr-10 ' : 'px-3.5 ') .
                    ($prefix ? 'rounded-r-xl ' : ($suffix ? 'rounded-l-xl ' : 'rounded-xl ')) .
                    ($hasError
                        ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20'
                        : 'border-slate-300 focus:border-[#E65100] focus:ring-[#E65100]/20'),
            ]) }}
        />

        @if($isPassword)
            <button
                type="button"
                x-on:click="showPassword = !showPassword"
                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                :title="showPassword ? 'পাসওয়ার্ড লুকান (Hide)' : 'পাসওয়ার্ড দেখুন (Show)'"
                class="absolute right-2.5 inline-flex items-center justify-center p-1 rounded-lg text-slate-400 hover:text-[#0F2942] hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-[#E65100]/30 transition cursor-pointer"
            >
                <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                </svg>
            </button>
        @endif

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
