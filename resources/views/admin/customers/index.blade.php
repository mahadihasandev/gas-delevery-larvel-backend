@extends('layouts.admin')

@section('title', 'Customers')

@php
    use App\Core\Support\Money;
@endphp

@section('content')
    <x-page-header
        title="কাস্টমার তালিকা (Customers)"
        subtitle="ঢাকার বাসা ও প্রতিষ্ঠানের কাস্টমার ডিরেক্টরি।"
    >
        <x-slot:actions>
            @if(auth()->user()->hasPermission('orders.create'))
                <x-button :href="route('admin.orders.create')" variant="primary" size="sm">
                    + নতুন ফোন অর্ডার (New Order)
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-card class="mb-3">
        <form method="GET" action="{{ route('admin.customers.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <x-input name="search" label="খুঁজুন (Search)" :value="$filters['search']" placeholder="নাম, মোবাইল নাম্বার বা এলাকা" />

            <x-select
                name="area"
                label="এলাকা (Area)"
                placeholder="সব এলাকা (All areas)"
                :selected="$filters['area']"
                :options="$areas->mapWithKeys(fn ($a) => [$a => $a])->all()"
            />

            <div class="flex items-center gap-2">
                <x-button type="submit" variant="secondary" class="flex-1">খুঁজুন (Search)</x-button>
                @if(array_filter($filters))
                    <x-button :href="route('admin.customers.index')" variant="outline">Reset</x-button>
                @endif
            </div>
        </form>
    </x-card>

    <x-card :padding="false">
        @if($customers->isEmpty())
            <x-empty-state title="No customers found" description="Customers are created automatically when you take phone-in orders." />
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5 text-left">Customer</th>
                            <th class="px-4 py-3.5 text-left">Phone</th>
                            <th class="px-4 py-3.5 text-left">অ্যাকাউন্ট / গুগল অথ (Auth)</th>
                            <th class="px-4 py-3.5 text-left">Address &amp; Area</th>
                            <th class="px-4 py-3.5 text-right">Orders</th>
                            <th class="px-4 py-3.5 text-right">Total Spent</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($customers as $customer)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        @if($customer->user?->google_avatar_url)
                                            <img
                                                src="{{ $customer->user->google_avatar_url }}"
                                                alt="{{ $customer->name }}"
                                                class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200 shrink-0"
                                                referrerpolicy="no-referrer"
                                            />
                                        @else
                                            <div class="w-8 h-8 rounded-full bg-[#0F2942]/10 text-[#0F2942] font-bold text-xs flex items-center justify-center shrink-0">
                                                {{ strtoupper(substr($customer->name, 0, 1)) }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.customers.show', $customer) }}" class="font-semibold text-[#0F2942] hover:text-[#E65100]">
                                                {{ $customer->name }}
                                            </a>
                                            @if($customer->orders_max_created_at)
                                                <div class="text-[11px] text-slate-400">
                                                    Last order {{ \Illuminate\Support\Carbon::parse($customer->orders_max_created_at)->diffForHumans() }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                                    <x-phone-link :phone="$customer->phone" />
                                    @if($customer->alt_phone)
                                        <div class="mt-0.5 text-[11px]"><x-phone-link :phone="$customer->alt_phone" /></div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    <x-google-auth-badge :user="$customer->user" :show-push="true" :show-id="true" />
                                    @if($customer->user?->email)
                                        <div class="mt-1 text-[11px] text-slate-500 truncate max-w-[210px]" title="{{ $customer->user->email }}">
                                            {{ $customer->user->email }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-600 max-w-xs">
                                    <p class="truncate font-medium text-[#0F2942]">{{ $customer->area ?: 'Dhaka' }}</p>
                                    <p class="truncate text-slate-500">{{ $customer->address }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums font-medium text-[#0F2942]">
                                    {{ $customer->orders_count }}
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums font-semibold text-[#0F2942]">
                                    {{ Money::format($customer->total_spent ?? 0) }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-2">
                                        @if(auth()->user()->hasPermission('orders.create'))
                                            <x-button :href="route('admin.orders.create', ['phone' => $customer->phone])" variant="primary" size="xs">
                                                + Order
                                            </x-button>
                                        @endif
                                        <x-button :href="route('admin.customers.show', $customer)" variant="outline" size="xs">
                                            View
                                        </x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile stacked cards --}}
            <div class="md:hidden divide-y divide-slate-100">
                @foreach($customers as $customer)
                    <div class="p-4 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <a href="{{ route('admin.customers.show', $customer) }}" class="font-bold text-sm text-[#0F2942]">
                                    {{ $customer->name }}
                                </a>
                                <div class="text-xs mt-0.5"><x-phone-link :phone="$customer->phone" /></div>
                            </div>
                            <span class="text-xs font-bold text-[#0F2942] tabular-nums">
                                {{ $customer->orders_count }} orders · {{ Money::format($customer->total_spent ?? 0) }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500">{{ $customer->area ? $customer->area.' — ' : '' }}{{ $customer->address }}</p>
                        <div class="pt-0.5 space-y-1">
                            <x-google-auth-badge :user="$customer->user" :show-push="true" :show-id="true" />
                            @if($customer->user?->email)
                                <p class="text-[11px] text-slate-500">{{ $customer->user->email }}</p>
                            @endif
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-1">
                            @if(auth()->user()->hasPermission('orders.create'))
                                <x-button :href="route('admin.orders.create', ['phone' => $customer->phone])" variant="primary" size="xs">+ Order</x-button>
                            @endif
                            <x-button :href="route('admin.customers.show', $customer)" variant="outline" size="xs">View</x-button>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($customers->hasPages())
                <div class="px-5 py-4 border-t border-slate-100">
                    {{ $customers->links() }}
                </div>
            @endif
        @endif
    </x-card>
@endsection
