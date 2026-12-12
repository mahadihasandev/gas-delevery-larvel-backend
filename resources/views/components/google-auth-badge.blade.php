@props([
    'user' => null,
    'showPush' => false,
    'showId' => false,
])

@php
    $isGoogle = $user !== null && $user->isGoogleAuthenticated();
    $hasPush = $user !== null && $user->hasPushToken();
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-center gap-1.5']) }}>
    @if($user === null)
        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 ring-1 ring-inset ring-slate-200">
            ফোন অর্ডার (Phone Only)
        </span>
    @elseif($isGoogle)
        <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-700 ring-1 ring-inset ring-blue-200">
            <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.3h6.45a5.52 5.52 0 0 1-2.39 3.62v3h3.87c2.26-2.08 3.56-5.15 3.56-8.65z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.91l-3.87-3c-1.07.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.71-4.95H1.29v3.1A12 12 0 0 0 12 24z"/>
                <path fill="#FBBC05" d="M5.29 14.29a7.2 7.2 0 0 1 0-4.58v-3.1H1.29a12 12 0 0 0 0 10.78l4-3.1z"/>
                <path fill="#EA4335" d="M12 4.76c1.76 0 3.34.61 4.59 1.79l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.29 6.61l4 3.1C6.23 6.87 8.88 4.76 12 4.76z"/>
            </svg>
            Google Auth
        </span>
    @else
        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">
            Email &amp; Password
        </span>
    @endif

    @if($user !== null && $user->hasVerifiedEmail())
        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200" title="Email Verified">
            ✓ Verified
        </span>
    @endif

    @if($showPush && $user !== null)
        @if($hasPush)
            <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800 ring-1 ring-inset ring-amber-200" title="FCM Push Active">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                Push Active
            </span>
        @else
            <span class="inline-flex items-center gap-1 rounded-full bg-slate-50 px-2 py-0.5 text-[10px] font-medium text-slate-400 ring-1 ring-inset ring-slate-200" title="No FCM Push Token">
                Push Off
            </span>
        @endif
    @endif

    @if($showId && $user !== null && filled($user->google_id))
        <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] text-slate-600" title="Google Account ID: {{ $user->google_id }}">
            ID: {{ \Illuminate\Support\Str::limit($user->google_id, 14, '…') }}
        </code>
    @endif
</div>
