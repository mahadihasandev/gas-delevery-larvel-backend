@extends('layouts.admin')

@section('title', 'Products & Brands')

@php
    use App\Core\Support\Money;
@endphp

@section('content')
    <x-page-header
        title="পণ্য ও ব্র্যান্ড (Products &amp; Brands)"
        subtitle="সিলিন্ডার রিফিল, নতুন প্যাকেজ, চুলা-পাইপ এবং এলপিজি ব্র্যান্ড পরিচালনা করুন।"
    >
        <x-slot:actions>
            <x-button :href="route('admin.prices.index')" variant="outline" size="sm">
                আজকের দাম আপডেট (Today's Prices)
            </x-button>
            <x-button :href="route('admin.products.create')" variant="primary" size="sm">
                + নতুন পণ্য (Add Product)
            </x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Sub-nav tabs --}}
    <div class="mb-5 border-b border-slate-200 flex items-center gap-6 text-sm font-semibold">
        <a href="{{ route('admin.products.index') }}" class="pb-3 border-b-2 border-[#E65100] text-[#E65100]">
            পণ্য (Products)
        </a>
        <a href="{{ route('admin.brands.index') }}" class="pb-3 border-b-2 border-transparent text-slate-500 hover:text-[#0F2942] transition">
            ব্র্যান্ড (Brands {{ $brands->count() }})
        </a>
    </div>

    {{-- Filters --}}
    <x-card class="mb-3">
        <form method="GET" action="{{ route('admin.products.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <x-input name="search" label="Search" :value="$filters['search']" placeholder="Product name or SKU" />

            <x-select
                name="type"
                label="Type"
                placeholder="All types"
                :selected="$filters['type']"
                :options="collect($types)->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all()"
            />

            <x-select
                name="brand_id"
                label="Brand"
                placeholder="All brands"
                :selected="$filters['brand_id']"
                :options="$brands->pluck('name', 'id')->all()"
            />

            <x-select
                name="status"
                label="Status"
                placeholder="All statuses"
                :selected="$filters['status']"
                :options="['active' => 'Active', 'inactive' => 'Inactive']"
            />

            <div class="flex items-center gap-2">
                <x-button type="submit" variant="secondary" class="flex-1">Filter</x-button>
                @if(array_filter($filters))
                    <x-button :href="route('admin.products.index')" variant="outline">Reset</x-button>
                @endif
            </div>
        </form>
    </x-card>

    <x-card :padding="false">
        @if($products->isEmpty())
            <x-empty-state title="No products found" description="Create a new refill, package, or accessory product.">
                <x-button :href="route('admin.products.create')" size="sm">+ Add Product</x-button>
            </x-empty-state>
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5 text-left">Product</th>
                            <th class="px-4 py-3.5 text-left">Type</th>
                            <th class="px-4 py-3.5 text-left">Brand</th>
                            <th class="px-4 py-3.5 text-right">Current Price</th>
                            <th class="px-4 py-3.5 text-left">Status</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($products as $product)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        @if($product->imageUrl())
                                            <img
                                                src="{{ $product->imageUrl() }}"
                                                alt="{{ $product->name }}"
                                                class="w-10 h-10 rounded-lg object-cover border border-slate-200 bg-slate-50 shrink-0"
                                            />
                                        @endif
                                        <div class="min-w-0">
                                            <div class="font-semibold text-[#0F2942]">{{ $product->name }}</div>
                                            <div class="text-xs text-slate-400 font-mono mt-0.5">
                                                {{ $product->sku }}
                                                @if($product->size_kg)
                                                    · {{ rtrim(rtrim((string) $product->size_kg, '0'), '.') }} kg
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <x-badge color="slate" size="xs">{{ $product->type->label() }}</x-badge>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-slate-600">
                                    {{ $product->brand?->name ?? '—' }}
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-right font-bold text-[#0F2942] tabular-nums">
                                    {{ Money::format($product->current_price) }}
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <x-badge :color="$product->is_active ? 'emerald' : 'slate'" size="xs" :dot="true">
                                        {{ $product->is_active ? 'Active' : 'Inactive' }}
                                    </x-badge>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <x-button :href="route('admin.products.edit', $product)" variant="outline" size="xs">
                                            Edit
                                        </x-button>
                                        <form method="POST" action="{{ route('admin.products.toggle', $product) }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-button type="submit" :variant="$product->is_active ? 'ghost' : 'secondary'" size="xs">
                                                {{ $product->is_active ? 'Deactivate' : 'Activate' }}
                                            </x-button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile cards --}}
            <div class="md:hidden divide-y divide-slate-100">
                @foreach($products as $product)
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-3 min-w-0">
                                @if($product->imageUrl())
                                    <img
                                        src="{{ $product->imageUrl() }}"
                                        alt="{{ $product->name }}"
                                        class="w-10 h-10 rounded-lg object-cover border border-slate-200 bg-slate-50 shrink-0"
                                    />
                                @endif
                                <div class="min-w-0">
                                    <p class="font-semibold text-sm text-[#0F2942] truncate">{{ $product->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $product->brand?->name ?? 'No brand' }} · {{ $product->type->label() }}</p>
                                </div>
                            </div>
                            <span class="font-bold text-sm text-[#0F2942] tabular-nums shrink-0">{{ Money::format($product->current_price) }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 pt-1">
                            <x-badge :color="$product->is_active ? 'emerald' : 'slate'" size="xs">
                                {{ $product->is_active ? 'Active' : 'Inactive' }}
                            </x-badge>
                            <div class="flex items-center gap-2">
                                <x-button :href="route('admin.products.edit', $product)" variant="outline" size="xs">Edit</x-button>
                                <form method="POST" action="{{ route('admin.products.toggle', $product) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-button type="submit" variant="ghost" size="xs">
                                        {{ $product->is_active ? 'Deactivate' : 'Activate' }}
                                    </x-button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($products->hasPages())
                <div class="px-5 py-4 border-t border-slate-100">
                    {{ $products->links() }}
                </div>
            @endif
        @endif
    </x-card>
@endsection
