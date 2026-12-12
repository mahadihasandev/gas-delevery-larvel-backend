@props(['phone'])

@if(filled($phone))
    @php
        $tel = preg_replace('/[^0-9+]/', '', (string) $phone);
    @endphp
    <a
        href="tel:{{ $tel }}"
        {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 text-slate-600 hover:text-[#E65100] font-medium tabular-nums transition']) }}
    >
        <svg class="w-3.5 h-3.5 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" />
        </svg>
        <span>{{ $phone }}</span>
    </a>
@else
    <span class="text-slate-400">—</span>
@endif
