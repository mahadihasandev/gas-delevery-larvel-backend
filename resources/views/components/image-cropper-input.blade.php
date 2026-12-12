@props([
    'name' => 'image',
    'label' => 'ছবি আপলোড করুন (Upload Image)',
    'maxKb' => 200,
    'aspect' => '1:1',
    'existingUrl' => null,
    'hint' => null,
])

@php
    $inputId = 'cropper_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $name) . '_' . \Illuminate\Support\Str::random(5);
    $maxWidth = (int) $maxKb <= 200 ? 900 : 1440;
    $hasError = $errors->has($name);
@endphp

<div
    x-data="imageCropper({
        maxKb: {{ (int) $maxKb }},
        maxWidth: {{ $maxWidth }},
        aspect: '{{ $aspect }}',
        existingUrl: @js($existingUrl ?? '')
    })"
    class="space-y-2"
>
    <div class="flex items-center justify-between gap-2">
        <label for="{{ $inputId }}" class="block text-sm font-medium text-[#0F2942]">
            {{ $label }}
        </label>
        <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">
            সর্বোচ্চ &lt; {{ (int) $maxKb }} KB · Auto Crop &amp; Compress
        </span>
    </div>

    <div class="rounded-xl border {{ $hasError ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200 bg-slate-50/70' }} p-3 space-y-2.5">
        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
            {{-- Live preview thumbnail --}}
            <template x-if="previewUrl">
                <div class="relative shrink-0">
                    <img
                        :src="previewUrl"
                        alt="Preview"
                        class="{{ $aspect === '16:9' || $aspect === '2:1' ? 'w-36 h-20' : 'w-20 h-20' }} rounded-xl object-cover border border-slate-200 bg-white shadow-xs"
                    />
                    <template x-if="croppedSizeKb !== null">
                        <span
                            class="absolute -bottom-1.5 -right-1.5 rounded-full bg-emerald-600 px-1.5 py-0.5 text-[10px] font-bold text-white shadow-xs"
                            x-text="croppedSizeKb + ' KB'"
                        ></span>
                    </template>
                </div>
            </template>

            <div class="flex-1 min-w-0 space-y-2">
                <input
                    id="{{ $inputId }}"
                    x-ref="fileInput"
                    type="file"
                    name="{{ $name }}"
                    accept="image/jpeg,image/png,image/webp"
                    x-on:change="onFileSelected($event)"
                    class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-orange-50 file:text-[#E65100] file:font-semibold hover:file:bg-orange-100 cursor-pointer"
                />

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <template x-if="croppedSizeKb !== null">
                        <span class="inline-flex items-center gap-1 font-semibold text-emerald-700">
                            ✓ ক্রপ ও কমপ্রেস সম্পন্ন (<span x-text="croppedSizeKb"></span> KB / &lt; {{ (int) $maxKb }} KB)
                        </span>
                    </template>
                    <template x-if="img">
                        <button
                            type="button"
                            x-on:click="openRecrop()"
                            class="text-[#E65100] font-semibold hover:underline cursor-pointer"
                        >
                            পুনরায় ক্রপ (Re-crop)
                        </button>
                    </template>
                    <template x-if="croppedSizeKb !== null">
                        <button
                            type="button"
                            x-on:click="clearSelection()"
                            class="text-slate-500 hover:text-rose-600 font-medium cursor-pointer"
                        >
                            মুছুন (Clear)
                        </button>
                    </template>
                </div>

                @if($hint)
                    <p class="text-[11px] text-slate-500">{{ $hint }}</p>
                @else
                    <p class="text-[11px] text-slate-500">যেকোনো সাইজের ছবি দিন — ক্রপ করার পর স্বয়ংক্রিয়ভাবে {{ (int) $maxKb }} KB এর নিচে কমপ্রেস হবে।</p>
                @endif
            </div>
        </div>

        <template x-if="errorMessage">
            <p class="text-xs font-medium text-rose-600" x-text="errorMessage"></p>
        </template>

        @error($name)
            <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Interactive Cropper Modal --}}
    <div
        x-show="modalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/75 p-4 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-label="Image Cropper"
    >
        <div
            x-on:click.stop
            class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden"
        >
            {{-- Header --}}
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50/70">
                <div>
                    <h3 class="text-sm font-bold text-[#0F2942]">ছবি ক্রপ ও অ্যাডজাস্ট করুন (Crop &amp; Adjust Image)</h3>
                    <p class="text-[11px] text-slate-500">ড্র্যাগ করে পজিশন ঠিক করুন, জুম ও রোটেশন দিন · আউটপুট স্বয়ংক্রিয়ভাবে &lt; {{ (int) $maxKb }} KB হবে</p>
                </div>
                <button
                    type="button"
                    x-on:click="cancelCrop()"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 cursor-pointer"
                    aria-label="Close cropper"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Interactive Canvas Stage --}}
            <div class="p-4 bg-slate-950 flex justify-center">
                <canvas
                    x-ref="cropCanvas"
                    width="520"
                    height="340"
                    x-on:pointerdown="startDrag($event)"
                    x-on:pointermove="onDrag($event)"
                    x-on:pointerup="endDrag()"
                    x-on:pointercancel="endDrag()"
                    x-on:wheel="onWheel($event)"
                    class="w-full max-w-[520px] aspect-[520/340] rounded-xl cursor-grab active:cursor-grabbing touch-none select-none"
                ></canvas>
            </div>

            {{-- Controls --}}
            <div class="px-5 py-4 space-y-3 bg-white">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    {{-- Aspect Ratio Presets --}}
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-xs font-semibold text-slate-500 mr-1">অনুপাত (Ratio):</span>
                        <template x-for="preset in aspectPresets" :key="preset.id">
                            <button
                                type="button"
                                x-on:click="setAspect(preset.id)"
                                :class="aspect === preset.id
                                    ? 'bg-[#E65100] text-white border-[#E65100]'
                                    : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                                class="px-2.5 py-1 rounded-lg border text-xs font-semibold transition cursor-pointer"
                                x-text="preset.label"
                            ></button>
                        </template>
                    </div>

                    {{-- Rotate & Reset --}}
                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            x-on:click="rotate(-90)"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                            title="Rotate Left"
                        >↺ 90°</button>
                        <button
                            type="button"
                            x-on:click="rotate(90)"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                            title="Rotate Right"
                        >↻ 90°</button>
                        <button
                            type="button"
                            x-on:click="resetAdjustments()"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer"
                        >রিসেট (Reset)</button>
                    </div>
                </div>

                {{-- Zoom Slider --}}
                <div class="flex items-center gap-3">
                    <span class="text-xs font-semibold text-slate-600 shrink-0">জুম (Zoom)</span>
                    <input
                        type="range"
                        min="1"
                        max="3"
                        step="0.02"
                        x-model.number="zoom"
                        x-on:input="onZoomInput()"
                        class="flex-1 accent-[#E65100] cursor-pointer"
                    />
                    <span class="text-xs font-mono font-semibold text-slate-600 w-10 text-right" x-text="zoom.toFixed(1) + 'x'"></span>
                </div>

                {{-- Footer Actions --}}
                <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button
                        type="button"
                        x-on:click="cancelCrop()"
                        class="px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                    >
                        বাতিল (Cancel)
                    </button>
                    <button
                        type="button"
                        x-on:click="applyCrop()"
                        :disabled="processing"
                        class="px-4 py-2 rounded-xl bg-[#E65100] hover:bg-[#BF360C] text-white text-xs font-bold shadow-xs transition disabled:opacity-60 cursor-pointer"
                    >
                        <span x-show="!processing">ক্রপ ও কমপ্রেস করুন (&lt; {{ (int) $maxKb }} KB)</span>
                        <span x-show="processing" x-cloak>কমপ্রেস হচ্ছে…</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
