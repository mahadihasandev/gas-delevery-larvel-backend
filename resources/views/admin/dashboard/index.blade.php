@extends('layouts.admin')

@section('title', 'Overview')

@php
    use App\Core\Support\Money;
@endphp

@section('content')
    <div x-data="{
        hideAmounts: localStorage.getItem('gd_hide_amounts') === '1',
        toggleAmounts() {
            this.hideAmounts = !this.hideAmounts;
            localStorage.setItem('gd_hide_amounts', this.hideAmounts ? '1' : '0');
        }
    }">
    <x-page-header
        title="অপারেশন ওভারভিউ (Operations Overview)"
        subtitle="আজকের ডেলিভারি, আয়, হাতে থাকা নগদ এবং রাইডারদের লাইভ অবস্থানের চিত্র।"
    >
        <x-slot:actions>
            <button
                type="button"
                x-on:click="toggleAmounts()"
                :title="hideAmounts ? 'হিসাব দেখান (Show amounts)' : 'হিসাব লুকান (Hide amounts)'"
                :aria-label="hideAmounts ? 'Show financial amounts' : 'Hide financial amounts'"
                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#0F2942] shadow-xs hover:bg-slate-50 hover:border-slate-300 transition cursor-pointer"
            >
                <svg x-show="!hideAmounts" class="w-4 h-4 text-[#E65100]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <svg x-show="hideAmounts" x-cloak class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                </svg>
                <span x-text="hideAmounts ? 'দেখান (Show)' : 'লুকান (Hide)'">লুকান (Hide)</span>
            </button>
            @if(auth()->user()->hasPermission('prices.manage'))
                <x-button :href="route('admin.prices.index')" variant="outline" size="sm">
                    দৈনিক দাম আপডেট (Daily Prices)
                </x-button>
            @endif
            @if(auth()->user()->hasPermission('orders.create'))
                <x-button :href="route('admin.orders.create')" variant="primary" size="sm">
                    + নতুন ফোন অর্ডার (New Order)
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Prominent stale-price warning banner --}}
    @if($staleProducts->isNotEmpty())
        <div
            role="alert"
            class="mb-3 rounded-xl border-2 border-[#E65100]/35 bg-gradient-to-r from-orange-50 via-amber-50 to-orange-50 px-5 py-3.5 shadow-xs"
        >
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-[#E65100] text-white flex items-center justify-center shrink-0 shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-[#0F2942]">
                            Today's gas prices are not confirmed for {{ $staleProducts->count() }} {{ $staleProducts->count() === 1 ? 'product' : 'products' }}
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-700">
                            LPG prices change daily. Confirm or update today's rates before taking phone orders:
                            <span class="font-medium text-[#BF360C]">
                                {{ $staleProducts->take(4)->map(fn ($p) => ($p->brand ? $p->brand->name.' ' : '').$p->name)->implode(', ') }}@if($staleProducts->count() > 4), +{{ $staleProducts->count() - 4 }} more @endif
                            </span>
                        </p>
                    </div>
                </div>
                @if(auth()->user()->hasPermission('prices.manage'))
                    <div class="shrink-0">
                        <x-button :href="route('admin.prices.index')" variant="primary" size="sm">
                            Review &amp; Confirm Prices
                        </x-button>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Top KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 mb-3">
        <x-stat-card
            label="আজকের আয় (Revenue Today)"
            :value="Money::format($revenueToday)"
            :raw-value="$revenueToday"
            :is-money="true"
            :hideable="true"
            :hint="$deliveredCountToday . ' টি অর্ডার আজ ডেলিভারি হয়েছে (Delivered)'"
            tone="orange"
            :href="route('admin.orders.index', ['status' => 'delivered', 'date' => now()->toDateString()])"
        >
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card
            label="আজকের অর্ডার (Orders Today)"
            :value="number_format($totalOrdersToday)"
            :raw-value="$totalOrdersToday"
            hint="আজ রাত ১২টার পর তৈরি (Created today)"
            tone="navy"
            :href="route('admin.orders.index', ['date' => now()->toDateString()])"
        >
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs p-5 card-hover">
            <div class="flex items-start justify-between gap-3">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">নগদ বনাম বিকাশ (Cash vs bKash)</p>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/60 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                    </svg>
                </div>
            </div>
            <div class="mt-2.5 grid grid-cols-2 gap-3">
                <div class="rounded-lg bg-slate-50 px-3 py-2">
                    <span class="block text-[11px] font-medium text-slate-500">নগদ (Cash)</span>
                    <span x-show="!hideAmounts" class="text-base font-bold text-[#0F2942] tabular-nums">{{ Money::format($cashCollectedToday) }}</span>
                    <span x-show="hideAmounts" x-cloak class="text-base font-bold text-slate-400 tracking-widest">৳ ••••</span>
                </div>
                <div class="rounded-lg bg-pink-50/70 px-3 py-2">
                    <span class="block text-[11px] font-medium text-pink-700">বিকাশ যাচাইকৃত (bKash)</span>
                    <span x-show="!hideAmounts" class="text-base font-bold text-[#0F2942] tabular-nums">{{ Money::format($bkashVerifiedToday) }}</span>
                    <span x-show="hideAmounts" x-cloak class="text-base font-bold text-slate-400 tracking-widest">৳ ••••</span>
                    @if($bkashPendingToday > 0)
                        <span x-show="!hideAmounts" class="block text-[10px] text-amber-700 font-medium">+{{ Money::format($bkashPendingToday) }} pending</span>
                    @endif
                </div>
            </div>
        </div>

        <x-stat-card
            label="বিকাশ যাচাই বাকি (bKash Pending)"
            :value="number_format($pendingBkashCount)"
            :raw-value="$pendingBkashCount"
            :hint="$pendingBkashCount > 0 ? Money::format($pendingBkashAmount) . ' যাচাইয়ের অপেক্ষায়' : 'সব বিকাশ TrxID যাচাই হয়েছে'"
            :tone="$pendingBkashCount > 0 ? 'amber' : 'emerald'"
            :href="route('admin.payments.index')"
        >
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card
            label="ডিউটিতে রাইডার (Riders On Duty)"
            :value="$ridersOnDuty . ' / ' . $totalActiveRiders"
            :hint="$ridersOnDuty > 0 ? 'ঢাকা রুটে সক্রিয় (Active)' : 'এখন কোনো রাইডার ডিউটিতে নেই'"
            tone="sky"
            :href="route('admin.tracking.index')"
        >
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card
            label="রাইডারের হাতে নগদ (Cash Held)"
            :value="Money::format($totalCashHeldByRiders)"
            :raw-value="$totalCashHeldByRiders"
            :is-money="true"
            :hideable="true"
            :hint="$totalCashHeldByRiders > 0 ? 'অফিসে জমার অপেক্ষায় (Unsettled)' : 'সব নগদ জমা সম্পন্ন'"
            :tone="$totalCashHeldByRiders > 0 ? 'orange' : 'emerald'"
            :href="route('admin.riders.index')"
        >
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9m18 0V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v3" />
                </svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    {{-- Today's orders by status --}}
    <x-card title="আজকের অর্ডার অবস্থা (Today's Orders by Status)" subtitle="অর্ডার দেখতে যেকোনো স্ট্যাটাসে ক্লিক করুন" class="mb-3">
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2">
            @foreach($ordersByStatus as $entry)
                <a
                    href="{{ route('admin.orders.index', ['status' => $entry['enum']->value, 'date' => now()->toDateString()]) }}"
                    class="flex items-center justify-between p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/60 hover:bg-white hover:border-[#E65100]/40 transition"
                >
                    <x-badge :enum="$entry['enum']" :dot="true" />
                    <span class="text-lg font-bold text-[#0F2942] tabular-nums">{{ $entry['count'] }}</span>
                </a>
            @endforeach
        </div>
    </x-card>

    {{-- Bottom Grid: Recent Orders + Mini Live Map --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
        {{-- Recent orders --}}
        <div class="lg:col-span-7">
            <x-card title="সাম্প্রতিক অর্ডার (Recent Orders)" subtitle="সর্বশেষ ফোন ও অ্যাপ ডেলিভারি" :padding="false">
                <x-slot:actions>
                    <x-button :href="route('admin.orders.index')" variant="ghost" size="xs">
                        সব দেখুন (View all) →
                    </x-button>
                </x-slot:actions>

                @if($recentOrders->isEmpty())
                    <x-empty-state title="No orders yet" description="Create your first phone-in order to get started.">
                        <x-button :href="route('admin.orders.create')" size="sm">+ New Phone Order</x-button>
                    </x-empty-state>
                @else
                    {{-- Desktop table --}}
                    <div class="hidden md:block overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-sm">
                            <thead class="bg-slate-50/70 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-5 py-3 text-left">অর্ডার (Order)</th>
                                    <th class="px-4 py-3 text-left">কাস্টমার (Customer)</th>
                                    <th class="px-4 py-3 text-left">রাইডার (Rider)</th>
                                    <th class="px-4 py-3 text-left">অবস্থা (Status)</th>
                                    <th class="px-5 py-3 text-right">মোট (Total)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach($recentOrders as $order)
                                    <tr class="hover:bg-slate-50/70 transition">
                                        <td class="px-5 py-3 whitespace-nowrap">
                                            <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-[#E65100] hover:underline">
                                                {{ $order->code }}
                                            </a>
                                            <div class="text-[11px] text-slate-400">{{ $order->created_at->diffForHumans() }}</div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-medium text-[#0F2942]">{{ $order->customer->name }}</div>
                                            <div class="text-xs flex items-center gap-2">
                                                <x-phone-link :phone="$order->customer->phone" />
                                                @if($order->delivery_area)
                                                    <span class="text-slate-400">· {{ $order->delivery_area }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-xs">
                                            @if($order->rider)
                                                <a href="{{ route('admin.riders.show', $order->rider) }}" class="font-medium text-[#0F2942] hover:text-[#E65100]">
                                                    {{ $order->rider->name }}
                                                </a>
                                            @else
                                                <span class="text-amber-700 font-medium">Unassigned</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="flex flex-col items-start gap-1">
                                                <x-badge :enum="$order->status" size="xs" />
                                                <x-badge :enum="$order->payment_status" size="xs" />
                                            </div>
                                        </td>
                                        <td class="px-5 py-3 whitespace-nowrap text-right font-semibold text-[#0F2942] tabular-nums">
                                            {{ Money::format($order->total) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile stacked cards --}}
                    <div class="md:hidden divide-y divide-slate-100">
                        @foreach($recentOrders as $order)
                            <div class="p-4 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-sm text-[#E65100]">
                                        {{ $order->code }}
                                    </a>
                                    <span class="font-bold text-sm text-[#0F2942] tabular-nums">{{ Money::format($order->total) }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2 text-xs text-slate-600">
                                    <span>{{ $order->customer->name }} @if($order->delivery_area) · {{ $order->delivery_area }} @endif</span>
                                    <x-phone-link :phone="$order->customer->phone" />
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                    <div class="flex items-center gap-1.5">
                                        <x-badge :enum="$order->status" size="xs" />
                                        <x-badge :enum="$order->payment_status" size="xs" />
                                    </div>
                                    <span class="text-xs text-slate-500">
                                        {{ $order->rider ? 'Rider: '.$order->rider->name : 'Unassigned' }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        {{-- Mini live map --}}
        @if(auth()->user()->hasPermission('tracking.view'))
        <div class="lg:col-span-5" x-data="liveMap({ endpoint: '{{ route('admin.tracking.data') }}', pollIntervalMs: 10000 })">
            <x-card title="লাইভ রাইডার ম্যাপ (Live Rider Map)" subtitle="প্রতি ১০ সেকেন্ডে আপডেট হয়" :padding="false">
                <x-slot:actions>
                    <button
                        type="button"
                        x-on:click="fitAll()"
                        class="text-xs font-medium text-slate-500 hover:text-[#0F2942] px-2 py-1 rounded-lg hover:bg-slate-100 cursor-pointer"
                    >
                        সব দেখান (Fit all)
                    </button>
                    <x-button :href="route('admin.tracking.index')" variant="outline" size="xs">
                        বড় ম্যাপ (Full Map)
                    </x-button>
                </x-slot:actions>

                <div class="relative h-80 w-full bg-slate-100">
                    <div x-ref="mapCanvas" class="h-full w-full z-10"></div>

                    <div
                        x-show="loading"
                        x-transition.opacity
                        class="absolute inset-0 z-20 bg-slate-100/90 flex flex-col items-center justify-center gap-2 p-6"
                    >
                        <div class="w-10 h-10 rounded-full bg-[#E65100]/15 animate-pulse flex items-center justify-center text-[#E65100]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                            </svg>
                        </div>
                        <span class="text-xs font-medium text-slate-500">Loading Dhaka rider map…</span>
                    </div>
                </div>

                <x-slot:footer>
                    <div class="flex items-center justify-between text-xs text-slate-500">
                        <span class="flex items-center gap-3">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#E65100]"></span> On duty &amp; fresh
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span> Stale / off duty
                            </span>
                        </span>
                        <span x-text="error ? error : 'Updated ' + updatedAtLabel"></span>
                    </div>
                </x-slot:footer>
            </x-card>
        </div>
        @endif
    </div>
    </div>
@endsection
