@extends('layouts.admin')

@section('title', $customer->name)

@php
    use App\Core\Support\Money;
@endphp

@section('content')
    <x-page-header
        :title="$customer->name"
        :subtitle="($customer->area ?: 'Dhaka') . ' · ' . $customer->phone"
        :back-url="route('admin.customers.index')"
        back-label="All customers"
    >
        <x-slot:actions>
            @if(auth()->user()->hasPermission('customers.edit'))
                <x-button :href="route('admin.customers.edit', $customer)" variant="outline" size="sm">
                    Edit Customer
                </x-button>
            @endif
            @if(auth()->user()->hasPermission('orders.create'))
                <x-button :href="route('admin.orders.create', ['phone' => $customer->phone])" variant="primary" size="sm">
                    + New Order for Customer
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
        <div class="lg:col-span-4 space-y-3">
            <x-card title="Contact &amp; Address">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500">Primary Mobile</dt>
                        <dd class="mt-0.5"><x-phone-link :phone="$customer->phone" /></dd>
                    </div>
                    @if($customer->alt_phone)
                        <div>
                            <dt class="text-xs text-slate-500">Alternate Mobile</dt>
                            <dd class="mt-0.5"><x-phone-link :phone="$customer->alt_phone" /></dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-xs text-slate-500">Delivery Address</dt>
                        <dd class="mt-0.5 text-[#0F2942] font-medium">{{ $customer->address }}</dd>
                    </div>
                    @if($customer->area)
                        <div>
                            <dt class="text-xs text-slate-500">Area</dt>
                            <dd class="mt-0.5 text-[#0F2942]">{{ $customer->area }}</dd>
                        </div>
                    @endif
                    @if($customer->landmark)
                        <div>
                            <dt class="text-xs text-slate-500">Landmark</dt>
                            <dd class="mt-0.5 text-[#0F2942]">{{ $customer->landmark }}</dd>
                        </div>
                    @endif
                    @if($customer->notes)
                        <div>
                            <dt class="text-xs text-slate-500">Customer Notes</dt>
                            <dd class="mt-0.5 text-slate-600 text-xs">{{ $customer->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </x-card>

            <div class="grid grid-cols-2 gap-4">
                <x-stat-card label="Total Orders" :value="number_format($totalOrders)" tone="navy" />
                <x-stat-card label="Total Spent" :value="Money::format($totalSpent)" tone="orange" />
            </div>
        </div>

        <div class="lg:col-span-8">
            <x-card title="Order History" :padding="false">
                @if($orders->isEmpty())
                    <x-empty-state title="No orders yet" description="Create an order for this customer to see history here." />
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($orders as $order)
                            <div class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 hover:bg-slate-50/70">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2.5">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="font-bold text-sm text-[#E65100] hover:underline">
                                            {{ $order->code }}
                                        </a>
                                        <x-badge :enum="$order->status" size="xs" />
                                        <x-badge :enum="$order->payment_status" size="xs" />
                                    </div>
                                    <p class="text-xs text-slate-600">
                                        {{ $order->items->map(fn ($i) => $i->quantity.'× '.$i->product_name)->implode(', ') }}
                                    </p>
                                    <p class="text-[11px] text-slate-400">
                                        {{ $order->created_at->format('d M Y, h:i A') }}
                                        @if($order->rider) · Rider: {{ $order->rider->name }} @endif
                                    </p>
                                </div>
                                <div class="text-left sm:text-right shrink-0">
                                    <div class="font-bold text-sm text-[#0F2942] tabular-nums">{{ Money::format($order->total) }}</div>
                                    <a href="{{ route('admin.orders.show', $order) }}" class="text-xs font-medium text-slate-500 hover:text-[#E65100]">
                                        View order →
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($orders->hasPages())
                        <div class="px-5 py-4 border-t border-slate-100">
                            {{ $orders->links() }}
                        </div>
                    @endif
                @endif
            </x-card>
        </div>
    </div>
@endsection
