@php
    $alerts = collect([
        ['type' => 'success', 'message' => session('success'), 'bg' => 'bg-emerald-50 border-emerald-200 text-emerald-900', 'iconBg' => 'text-emerald-600'],
        ['type' => 'error', 'message' => session('error'), 'bg' => 'bg-rose-50 border-rose-200 text-rose-900', 'iconBg' => 'text-rose-600'],
        ['type' => 'warning', 'message' => session('warning'), 'bg' => 'bg-amber-50 border-amber-200 text-amber-900', 'iconBg' => 'text-amber-600'],
        ['type' => 'info', 'message' => session('info'), 'bg' => 'bg-sky-50 border-sky-200 text-sky-900', 'iconBg' => 'text-sky-600'],
    ])->filter(fn (array $item) => filled($item['message']));
@endphp

@if($alerts->isNotEmpty() || $errors->any())
    <div class="space-y-3 mb-5">
        @foreach($alerts as $alert)
            <div
                x-data="{ show: true }"
                x-init="@if($alert['type'] === 'success' || $alert['type'] === 'info') setTimeout(() => show = false, 6000) @endif"
                x-show="show"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 -translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 -translate-y-2"
                role="alert"
                class="flex items-start gap-3 rounded-xl border px-4 py-3 text-sm shadow-xs {{ $alert['bg'] }}"
            >
                <svg class="w-5 h-5 shrink-0 mt-0.5 {{ $alert['iconBg'] }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    @if($alert['type'] === 'success')
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    @elseif($alert['type'] === 'error')
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    @else
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                    @endif
                </svg>
                <div class="flex-1 font-medium">{{ $alert['message'] }}</div>
                <button type="button" x-on:click="show = false" class="opacity-60 hover:opacity-100 cursor-pointer" aria-label="Dismiss">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        @endforeach

        @if($errors->any() && ! session('error'))
            <div
                x-data="{ show: true }"
                x-show="show"
                x-transition
                role="alert"
                class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900 shadow-xs"
            >
                <svg class="w-5 h-5 shrink-0 mt-0.5 text-rose-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
                <div class="flex-1">
                    <p class="font-semibold">Please check the form fields below:</p>
                    <ul class="mt-1 list-disc list-inside text-xs space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" x-on:click="show = false" class="opacity-60 hover:opacity-100 cursor-pointer" aria-label="Dismiss">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        @endif
    </div>
@endif
