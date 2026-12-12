@extends('layouts.admin')

@section('title', 'Orders')

@php
    use App\Core\Support\Money;
@endphp

@section('content')
    <x-page-header
        title="অর্ডার তালিকা (Orders)"
        subtitle="ফোন ও অ্যাপ এলপিজি অর্ডার, রাইডার নির্ধারণ এবং ডেলিভারি স্ট্যাটাস পরিচালনা করুন।"
    >
        <x-slot:actions>
            @if(auth()->user()->hasPermission('orders.create'))
                <x-button :href="route('admin.orders.create')" variant="primary" size="md">
                    + নতুন ফোন অর্ডার (New Order)
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Filters --}}
    <x-card class="mb-3">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <x-input
                name="search"
                label="খুঁজুন (Search)"
                :value="$filters['search']"
                placeholder="অর্ডার কোড, ফোন বা নাম"
            />

            <x-select
                name="status"
                label="অবস্থা (Status)"
                placeholder="সব স্ট্যাটাস (All)"
                :selected="$filters['status']"
                :options="collect($statuses)->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()"
            />

            <x-select
                name="rider_id"
                label="রাইডার (Rider)"
                placeholder="সব রাইডার (All)"
                :selected="$filters['rider_id']"
                :options="$riders->mapWithKeys(fn ($r) => [$r->id => $r->name . ($r->is_active ? '' : ' (Inactive)')])->all()"
            />

            <x-input
                name="date"
                label="তারিখ (Order Date)"
                type="date"
                :value="$filters['date']"
            />

            <div class="flex items-center gap-2">
                <x-button type="submit" variant="secondary" class="flex-1">ফিল্টার (Filter)</x-button>
                @if(array_filter($filters))
                    <x-button :href="route('admin.orders.index')" variant="outline">রিসেট</x-button>
                @endif
            </div>
        </form>
    </x-card>

    {{-- Orders table / mobile cards --}}
    <x-card :padding="false">
        @if($orders->isEmpty())
            <x-empty-state
                title="No orders match your filters"
                description="Try clearing the filters or take a new phone-in order."
            >
                @if(auth()->user()->hasPermission('orders.create'))
                    <x-button :href="route('admin.orders.create')" size="sm">+ New Phone Order</x-button>
                @endif
            </x-empty-state>
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5 text-left">অর্ডার (Order)</th>
                            <th class="px-4 py-3.5 text-left">কাস্টমার (Customer)</th>
                            <th class="px-4 py-3.5 text-left">পণ্য (Items)</th>
                            <th class="px-4 py-3.5 text-left">রাইডার (Rider)</th>
                            <th class="px-4 py-3.5 text-left">অবস্থা ও পেমেন্ট (Status)</th>
                            <th class="px-5 py-3.5 text-right">মোট (Total)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($orders as $order)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-[#E65100] hover:underline">
                                        {{ $order->code }}
                                    </a>
                                    <div class="text-xs text-slate-400 mt-0.5">
                                        {{ $order->created_at->format('d M, h:i A') }}
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <a href="{{ route('admin.customers.show', $order->customer_id) }}" class="font-medium text-[#0F2942] hover:text-[#E65100]">
                                        {{ $order->customer->name }}
                                    </a>
                                    <div class="mt-0.5 text-xs flex flex-wrap items-center gap-2">
                                        <x-phone-link :phone="$order->customer->phone" />
                                        @if($order->delivery_area)
                                            <span class="text-slate-400">· {{ $order->delivery_area }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-600 max-w-xs">
                                    @foreach($order->items as $item)
                                        <div class="truncate">
                                            <span class="font-semibold text-[#0F2942]">{{ $item->quantity }}×</span>
                                            {{ $item->product_name }}
                                        </div>
                                    @endforeach
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                                    @if($order->rider)
                                        <a href="{{ route('admin.riders.show', $order->rider) }}" class="font-medium text-[#0F2942] hover:text-[#E65100]">
                                            {{ $order->rider->name }}
                                        </a>
                                        <div class="text-slate-400">{{ $order->rider->phone }}</div>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 font-medium">
                                            Unassigned
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="flex flex-col items-start gap-1">
                                        <x-badge :enum="$order->status" size="xs" :dot="true" />
                                        <div class="flex items-center gap-1.5">
                                            <x-badge :enum="$order->payment_status" size="xs" />
                                            @if($order->payment_method)
                                                <span class="text-[11px] font-medium text-slate-500">{{ $order->payment_method->label() }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                    <div class="font-bold text-[#0F2942] tabular-nums">{{ Money::format($order->total) }}</div>
                                    <a href="{{ route('admin.orders.show', $order) }}" class="text-xs font-medium text-slate-500 hover:text-[#E65100]">
                                        Details →
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile stacked cards --}}
            <div class="md:hidden divide-y divide-slate-100">
                @foreach($orders as $order)
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-bold text-sm text-[#E65100]">
                                    {{ $order->code }}
                                </a>
                                <p class="text-[11px] text-slate-400">{{ $order->created_at->format('d M, h:i A') }}</p>
                            </div>
                            <span class="font-bold text-sm text-[#0F2942] tabular-nums">{{ Money::format($order->total) }}</span>
                        </div>

                        <div class="text-xs text-slate-700 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-[#0F2942]">{{ $order->customer->name }}</span>
                                <x-phone-link :phone="$order->customer->phone" />
                            </div>
                            @if($order->delivery_area)
                                <p class="text-slate-500">{{ $order->delivery_area }}</p>
                            @endif
                            <p class="text-slate-600">
                                {{ $order->items->map(fn ($i) => $i->quantity.'× '.$i->product_name)->implode(', ') }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <div class="flex items-center gap-1.5">
                                <x-badge :enum="$order->status" size="xs" :dot="true" />
                                <x-badge :enum="$order->payment_status" size="xs" />
                            </div>
                            <span class="text-xs text-slate-500">
                                {{ $order->rider ? $order->rider->name : 'Unassigned' }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($orders->hasPages())
                <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/40">
                    {{ $orders->links() }}
                </div>
            @endif
        @endif
    </x-card>
@endsection
