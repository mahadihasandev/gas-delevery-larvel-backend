@extends('layouts.admin')

@section('title', "Today's Prices")

@php
    use App\Core\Support\Money;
@endphp

@section('content')
    <x-page-header
        title="আজকের গ্যাস ও পণ্যের দাম (Today's Gas &amp; Product Prices)"
        subtitle="এলপিজি দাম প্রতিদিন পরিবর্তিত হয়। এক ক্লিকে আজকের রেট নিশ্চিত বা আপডেট করুন।"
    >
        <x-slot:actions>
            <x-button :href="route('admin.products.index')" variant="outline" size="sm">
                পণ্য ও ব্র্যান্ড পরিচালনা (Products &amp; Brands)
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @if($staleCount > 0)
        <div class="mb-5 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950 flex items-center gap-3">
            <span class="w-2.5 h-2.5 rounded-full bg-[#E65100] shrink-0"></span>
            <span>
                <strong>{{ $staleCount }}</strong> {{ $staleCount === 1 ? 'product has' : 'products have' }} not been updated today (highlighted below).
            </span>
        </div>
    @else
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 flex items-center gap-3">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
            <span>All {{ $totalActiveCount }} active products have confirmed prices for today ({{ now()->format('d M Y') }}).</span>
        </div>
    @endif

    @if($groupedProducts->isEmpty())
        <x-card>
            <x-empty-state title="No active products" description="Add products in the catalog first before setting daily prices.">
                <x-button :href="route('admin.products.create')" size="sm">+ Add Product</x-button>
            </x-empty-state>
        </x-card>
    @else
        <form method="POST" action="{{ route('admin.prices.update') }}">
            @csrf

            <div class="space-y-3">
                @foreach($groupedProducts as $group)
                    @php
                        /** @var \App\Modules\Catalog\Enums\ProductType $type */
                        $type = $group['type'];
                        $items = $group['products'];
                    @endphp

                    <x-card :title="$type->label()" :subtitle="$items->count() . ' active ' . ($items->count() === 1 ? 'item' : 'items')" :padding="false">
                        {{-- Desktop table --}}
                        <div class="hidden md:block overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100 text-sm">
                                <thead class="bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="px-5 py-3 text-left">পণ্য (Product)</th>
                                        <th class="px-4 py-3 text-left">অবস্থা (Status)</th>
                                        <th class="px-4 py-3 text-right">পূর্বের দাম (Previous)</th>
                                        <th class="px-4 py-3 text-left w-52">আজকের দাম (Today's Price {{ config('gasdelivery.currency_symbol') }})</th>
                                        <th class="px-5 py-3 text-right">ইতিহাস (History)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach($items as $product)
                                        @php
                                            $isStale = $product->isPriceStale();
                                            $latestHistory = $product->prices->first();
                                            $previousPrice = $isStale
                                                ? $product->current_price
                                                : ($latestHistory?->previous_price ?? $product->current_price);
                                            $inputValue = old('prices.'.$product->id, (float) $product->current_price);
                                        @endphp
                                        <tr @class([
                                            'transition',
                                            'bg-amber-50/60 hover:bg-amber-50' => $isStale,
                                            'hover:bg-slate-50/70' => ! $isStale,
                                        ])>
                                            <td class="px-5 py-3.5">
                                                <div class="font-semibold text-[#0F2942]">
                                                    {{ $product->brand ? $product->brand->name.' ' : '' }}{{ $product->name }}
                                                </div>
                                                <div class="text-xs text-slate-500 flex items-center gap-2 mt-0.5">
                                                    <span class="font-mono">{{ $product->sku }}</span>
                                                    @if($product->size_kg)
                                                        <span>· {{ rtrim(rtrim((string) $product->size_kg, '0'), '.') }} kg</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="px-4 py-3.5 whitespace-nowrap">
                                                @if($isStale)
                                                    <x-badge color="amber" size="xs" :dot="true">Not updated today</x-badge>
                                                @else
                                                    <x-badge color="emerald" size="xs" :dot="true">Updated {{ $product->price_updated_at->format('h:i A') }}</x-badge>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3.5 whitespace-nowrap text-right text-slate-600 tabular-nums font-medium">
                                                {{ Money::format($previousPrice) }}
                                            </td>
                                            <td class="px-4 py-3.5">
                                                <div class="relative flex items-center">
                                                    <span class="inline-flex items-center px-2.5 py-1.5 text-xs font-semibold text-slate-500 bg-slate-50 border border-r-0 border-slate-300 rounded-l-xl">
                                                        {{ config('gasdelivery.currency_symbol') }}
                                                    </span>
                                                    <input
                                                        type="number"
                                                        step="0.01"
                                                        min="0.01"
                                                        name="prices[{{ $product->id }}]"
                                                        value="{{ $inputValue }}"
                                                        required
                                                        aria-label="Today's price for {{ $product->name }}"
                                                        @class([
                                                            'block w-full rounded-r-xl text-sm font-semibold text-[#0F2942] bg-white border px-3 py-1.5 tabular-nums focus:outline-none focus:ring-2',
                                                            'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' => $errors->has('prices.'.$product->id),
                                                            'border-amber-300 focus:border-[#E65100] focus:ring-[#E65100]/20' => ! $errors->has('prices.'.$product->id) && $isStale,
                                                            'border-slate-300 focus:border-[#E65100] focus:ring-[#E65100]/20' => ! $errors->has('prices.'.$product->id) && ! $isStale,
                                                        ])
                                                    />
                                                </div>
                                                @error('prices.'.$product->id)
                                                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                                @enderror
                                            </td>
                                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                                <button
                                                    type="button"
                                                    x-data
                                                    x-on:click="$dispatch('open-modal', 'price-history-{{ $product->id }}')"
                                                    class="text-xs font-semibold text-[#0F2942] hover:text-[#E65100] cursor-pointer"
                                                >
                                                    History ({{ $product->prices->count() }})
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Mobile stacked cards --}}
                        <div class="md:hidden divide-y divide-slate-100">
                            @foreach($items as $product)
                                @php
                                    $isStale = $product->isPriceStale();
                                    $latestHistory = $product->prices->first();
                                    $previousPrice = $isStale
                                        ? $product->current_price
                                        : ($latestHistory?->previous_price ?? $product->current_price);
                                    $inputValue = old('prices.'.$product->id, (float) $product->current_price);
                                @endphp
                                <div @class(['p-4 space-y-3', 'bg-amber-50/60' => $isStale])>
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <p class="font-semibold text-sm text-[#0F2942]">
                                                {{ $product->brand ? $product->brand->name.' ' : '' }}{{ $product->name }}
                                            </p>
                                            <p class="text-xs text-slate-500 mt-0.5">Prev: {{ Money::format($previousPrice) }}</p>
                                        </div>
                                        @if($isStale)
                                            <x-badge color="amber" size="xs">Not updated today</x-badge>
                                        @else
                                            <x-badge color="emerald" size="xs">Confirmed</x-badge>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0.01"
                                            name="prices[{{ $product->id }}]"
                                            value="{{ $inputValue }}"
                                            required
                                            class="flex-1 rounded-xl text-sm font-semibold text-[#0F2942] bg-white border border-slate-300 px-3 py-2 tabular-nums"
                                        />
                                        <a href="{{ route('admin.prices.history', $product) }}" class="text-xs font-semibold text-[#E65100] shrink-0">
                                            History
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </x-card>
                @endforeach
            </div>

            <div class="mt-6 sticky bottom-4 z-20 flex justify-end">
                <div class="bg-white/95 backdrop-blur-xs border border-slate-200 rounded-2xl shadow-lg px-4 py-3 flex items-center gap-4">
                    <span class="hidden sm:inline text-xs text-slate-500">
                        Only changed or unconfirmed prices create a new daily record.
                    </span>
                    <x-button type="submit" variant="primary" size="lg">
                        Save &amp; Confirm Today's Prices
                    </x-button>
                </div>
            </div>
        </form>

        {{-- Per-product history modals --}}
        @foreach($groupedProducts as $group)
            @foreach($group['products'] as $product)
                <x-modal
                    name="price-history-{{ $product->id }}"
                    :title="($product->brand ? $product->brand->name.' ' : '').$product->name"
                    subtitle="Recent price changes (last 60 days)"
                    max-width="lg"
                >
                    @if($product->prices->isEmpty())
                        <p class="text-sm text-slate-500">No price history recorded yet.</p>
                    @else
                        <div class="overflow-x-auto max-h-80">
                            <table class="min-w-full divide-y divide-slate-100 text-xs">
                                <thead class="bg-slate-50 text-slate-500 uppercase">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Effective Date</th>
                                        <th class="px-3 py-2 text-right">Previous</th>
                                        <th class="px-3 py-2 text-right">New Price</th>
                                        <th class="px-3 py-2 text-left">Updated By</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($product->prices->take(15) as $entry)
                                        <tr>
                                            <td class="px-3 py-2 font-medium text-[#0F2942]">
                                                {{ $entry->effective_date->format('d M Y') }}
                                            </td>
                                            <td class="px-3 py-2 text-right text-slate-500 tabular-nums">
                                                {{ $entry->previous_price !== null ? Money::format($entry->previous_price) : '—' }}
                                            </td>
                                            <td class="px-3 py-2 text-right font-bold text-[#0F2942] tabular-nums">
                                                {{ Money::format($entry->price) }}
                                            </td>
                                            <td class="px-3 py-2 text-slate-600">
                                                {{ $entry->setter?->name ?? 'System' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                        <a href="{{ route('admin.prices.history', $product) }}" class="text-xs font-semibold text-[#E65100] hover:underline">
                            Open full history page →
                        </a>
                        <x-button type="button" variant="outline" size="sm" x-on:click="$dispatch('close-modal', 'price-history-{{ $product->id }}')">
                            Close
                        </x-button>
                    </div>
                </x-modal>
            @endforeach
        @endforeach
    @endif
@endsection
