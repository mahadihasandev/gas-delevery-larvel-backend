@extends('layouts.admin')

@section('title', 'Live Tracking')

@section('content')
    <div x-data="liveMap({ endpoint: '{{ route('admin.tracking.data') }}', pollIntervalMs: 10000 })">
        <x-page-header
            title="লাইভ রাইডার ট্র্যাকিং (Live Rider Tracking)"
            subtitle="লাইভ ম্যাপ ভিউ • প্রতি ১০ সেকেন্ডে আপডেট • {{ $staleAfterMinutes }} মিনিট পর পুরনো চিহ্নিত হয়"
        >
            <x-slot:actions>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-medium text-slate-600 shadow-xs">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span x-text="error ? error : 'আপডেট ' + updatedAtLabel"></span>
                </span>
                <x-button variant="outline" size="sm" x-on:click="fitAll()">
                    সব পিন দেখান (Fit All)
                </x-button>
                <x-button variant="secondary" size="sm" x-on:click="fetchData()">
                    রিফ্রেশ (Refresh)
                </x-button>
            </x-slot:actions>
        </x-page-header>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-stretch">
            {{-- Full-height Leaflet map --}}
            <div class="lg:col-span-8 xl:col-span-9">
                <div class="relative bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden h-[62vh] lg:h-[calc(100vh-12.5rem)] min-h-[460px]">
                    <div x-ref="mapCanvas" class="h-full w-full z-10"></div>

                    {{-- Skeleton while loading --}}
                    <div
                        x-show="loading"
                        x-transition.opacity
                        class="absolute inset-0 z-20 bg-slate-100 flex flex-col items-center justify-center gap-3 p-6"
                    >
                        <div class="w-full max-w-md space-y-3 animate-pulse">
                            <div class="h-4 bg-slate-200 rounded w-1/2 mx-auto"></div>
                            <div class="h-48 bg-slate-200 rounded-2xl w-full"></div>
                            <div class="h-3 bg-slate-200 rounded w-2/3 mx-auto"></div>
                        </div>
                        <p class="text-xs font-medium text-slate-500">Connecting to Dhaka live telemetry…</p>
                    </div>

                    {{-- Floating legend --}}
                    <div class="absolute bottom-3 left-3 z-20 bg-white/95 backdrop-blur-xs rounded-xl border border-slate-200 shadow-sm px-3 py-2 text-[11px] text-slate-600 flex flex-wrap items-center gap-3">
                        <span class="inline-flex items-center gap-1.5 font-medium">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#E65100]"></span> Rider (On duty, fresh)
                        </span>
                        <span class="inline-flex items-center gap-1.5 font-medium">
                            <span class="w-2.5 h-2.5 rounded-full bg-slate-500"></span> Rider (Stale / off duty)
                        </span>
                        <span class="inline-flex items-center gap-1.5 font-medium">
                            <span class="w-2.5 h-2.5 rounded-full bg-sky-600"></span> Active order pin
                        </span>
                    </div>
                </div>
            </div>

            {{-- Side list of riders with current order --}}
            <div class="lg:col-span-4 xl:col-span-3 flex flex-col">
                <x-card title="রাইডার তালিকা (Riders)" :padding="false" class="flex-1 flex flex-col max-h-[calc(100vh-12.5rem)]">
                    <x-slot:actions>
                        <span class="text-xs font-semibold text-slate-500" x-text="riders.length + ' active'"></span>
                    </x-slot:actions>

                    <div class="divide-y divide-slate-100 overflow-y-auto flex-1">
                        <template x-if="!loading && riders.length === 0">
                            <div class="p-6 text-center text-xs text-slate-500">
                                No active riders found.
                            </div>
                        </template>

                        <template x-for="rider in riders" :key="rider.id">
                            <div
                                x-on:click="focusRider(rider.id)"
                                :class="{
                                    'bg-orange-50/70 border-l-4 border-l-[#E65100]': selectedRiderId === rider.id,
                                    'opacity-70': !rider.is_fresh || !rider.is_on_duty
                                }"
                                class="p-4 hover:bg-slate-50 transition cursor-pointer"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span
                                                :class="rider.is_on_duty && rider.is_fresh ? 'bg-[#E65100]' : 'bg-slate-400'"
                                                class="w-2.5 h-2.5 rounded-full shrink-0"
                                            ></span>
                                            <span class="font-semibold text-sm text-[#0F2942] truncate" x-text="rider.name"></span>
                                        </div>
                                        <p class="mt-0.5 text-[11px] text-slate-500" x-text="rider.last_seen_human"></p>
                                    </div>
                                    <span
                                        :class="rider.is_on_duty ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-slate-500/20'"
                                        class="px-2 py-0.5 text-[11px] font-medium rounded-full ring-1 ring-inset shrink-0"
                                        x-text="rider.is_on_duty ? 'On duty' : 'Off duty'"
                                    ></span>
                                </div>

                                <div class="mt-2.5">
                                    <template x-if="rider.current_order">
                                        <div class="rounded-lg bg-slate-50 border border-slate-200/70 px-2.5 py-2 text-xs">
                                            <div class="flex items-center justify-between gap-2">
                                                <a
                                                    :href="rider.current_order.url"
                                                    x-on:click.stop
                                                    class="font-semibold text-[#E65100] hover:underline"
                                                    x-text="rider.current_order.code"
                                                ></a>
                                                <span class="text-[11px] font-medium text-slate-600" x-text="rider.current_order.status_label"></span>
                                            </div>
                                            <div class="mt-0.5 text-[11px] text-slate-500 truncate" x-text="(rider.current_order.area ? rider.current_order.area + ' · ' : '') + (rider.current_order.customer_name || '')"></div>
                                        </div>
                                    </template>
                                    <template x-if="!rider.current_order">
                                        <p class="text-xs text-slate-400 italic">No active order</p>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <x-slot:footer>
                        <div class="flex items-center justify-between text-xs text-slate-500">
                            <span>Pinned active orders</span>
                            <span class="font-semibold text-[#0F2942]" x-text="orders.length"></span>
                        </div>
                    </x-slot:footer>
                </x-card>
            </div>
        </div>
    </div>
@endsection
