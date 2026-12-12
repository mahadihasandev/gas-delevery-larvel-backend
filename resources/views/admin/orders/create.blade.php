@extends('layouts.admin')

@section('title', 'New Phone Order')

@php
    use App\Core\Support\Money;

    $initialCustomer = [
        'phone' => old('customer.phone', $prefillPhone),
        'name' => old('customer.name', ''),
        'alt_phone' => old('customer.alt_phone', ''),
        'address' => old('customer.address', ''),
        'area' => old('customer.area', ''),
        'landmark' => old('customer.landmark', ''),
        'lat' => old('customer.lat', ''),
        'lng' => old('customer.lng', ''),
    ];
@endphp

@section('content')
    <x-page-header
        title="ফোন অর্ডার গ্রহণ (Take Phone-In Order)"
        subtitle="কাস্টমারের মোবাইল নাম্বার লিখুন — পুরনো কাস্টমারের তথ্য স্বয়ংক্রিয়ভাবে পূরণ হবে।"
        :back-url="route('admin.orders.index')"
        back-label="সব অর্ডার (All orders)"
    />

    @if($hasStalePrices)
        <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 flex flex-wrap items-center justify-between gap-2">
            <span>Some active products have not had today's price confirmed yet.</span>
            <a href="{{ route('admin.prices.index') }}" class="font-semibold text-[#E65100] hover:underline">Confirm today's prices →</a>
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('admin.orders.store') }}"
        x-data="orderForm({
            products: @js($productData),
            initialItems: @js(old('items', [])),
            initialDeliveryFee: @js(old('delivery_fee', config('gasdelivery.delivery_fee', 0))),
            initialDiscount: @js(old('discount', 0)),
            initialCustomer: @js($initialCustomer),
            lookupUrl: '{{ route('admin.customers.lookup') }}',
            currencySymbol: '{{ config('gasdelivery.currency_symbol', '৳') }}'
        })"
    >
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
            {{-- Left column: Customer + Order Lines --}}
            <div class="lg:col-span-8 space-y-3">
                {{-- Customer details with debounced lookup --}}
                <x-card title="১. কাস্টমার ও ঠিকানা (Customer &amp; Delivery Address)" subtitle="মোবাইল নাম্বার দিলে পুরনো কাস্টমারের তথ্য অটো-ফিল হয়">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="customer_phone" class="block text-sm font-medium text-[#0F2942] mb-1.5">
                                ১. মোবাইল নাম্বার (Phone Number) <span class="text-[#E65100]">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    id="customer_phone"
                                    name="customer[phone]"
                                    type="tel"
                                    x-model="customer.phone"
                                    x-on:input="scheduleLookup()"
                                    placeholder="01811000001"
                                    required
                                    class="block w-full rounded-xl text-sm text-[#0F2942] bg-white border border-slate-300 px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:border-[#E65100] focus:ring-[#E65100]/20"
                                />
                                <div class="mt-1.5 min-h-[1.1rem] flex items-center gap-2 text-xs">
                                    <span x-show="lookupState === 'searching'" class="text-slate-500">Searching customer directory…</span>
                                    <span x-show="lookupState === 'found'" class="inline-flex items-center gap-1 text-emerald-700 font-medium" x-text="lookupMessage"></span>
                                    <span x-show="lookupState === 'not_found'" class="text-slate-500" x-text="lookupMessage"></span>
                                </div>
                            </div>
                            @error('customer.phone')
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="customer_name" class="block text-sm font-medium text-[#0F2942] mb-1.5">
                                ২. কাস্টমারের নাম (Customer Name) <span class="text-[#E65100]">*</span>
                            </label>
                            <input
                                id="customer_name"
                                name="customer[name]"
                                type="text"
                                x-model="customer.name"
                                placeholder="নাম লিখুন (যেমন: আয়েশা রহমান)"
                                required
                                class="block w-full rounded-xl text-sm text-[#0F2942] bg-white border border-slate-300 px-3.5 py-2 focus:outline-none focus:ring-2 focus:border-[#E65100] focus:ring-[#E65100]/20"
                            />
                            @error('customer.name')
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="customer_alt_phone" class="block text-sm font-medium text-[#0F2942] mb-1.5">
                                বিকল্প মোবাইল (Alternate Phone)
                            </label>
                            <input
                                id="customer_alt_phone"
                                name="customer[alt_phone]"
                                type="tel"
                                x-model="customer.alt_phone"
                                placeholder="Optional second number"
                                class="block w-full rounded-xl text-sm text-[#0F2942] bg-white border border-slate-300 px-3.5 py-2 focus:outline-none focus:ring-2 focus:border-[#E65100] focus:ring-[#E65100]/20"
                            />
                            @error('customer.alt_phone')
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="customer_address" class="block text-sm font-medium text-[#0F2942] mb-1.5">
                                ৩. ঠিকানা (Delivery Address) <span class="text-[#E65100]">*</span>
                            </label>
                            <textarea
                                id="customer_address"
                                name="customer[address]"
                                rows="2"
                                x-model="customer.address"
                                placeholder="House, road, flat/floor"
                                required
                                class="block w-full rounded-xl text-sm text-[#0F2942] bg-white border border-slate-300 px-3.5 py-2 focus:outline-none focus:ring-2 focus:border-[#E65100] focus:ring-[#E65100]/20"
                            ></textarea>
                            @error('customer.address')
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="customer_area" class="block text-sm font-medium text-[#0F2942] mb-1.5">
                                Dhaka Area
                            </label>
                            <input
                                id="customer_area"
                                name="customer[area]"
                                type="text"
                                x-model="customer.area"
                                placeholder="e.g. Dhanmondi, Mirpur, Banani"
                                class="block w-full rounded-xl text-sm text-[#0F2942] bg-white border border-slate-300 px-3.5 py-2 focus:outline-none focus:ring-2 focus:border-[#E65100] focus:ring-[#E65100]/20"
                            />
                        </div>

                        <div>
                            <label for="customer_landmark" class="block text-sm font-medium text-[#0F2942] mb-1.5">
                                Landmark
                            </label>
                            <input
                                id="customer_landmark"
                                name="customer[landmark]"
                                type="text"
                                x-model="customer.landmark"
                                placeholder="e.g. Near Rapa Plaza"
                                class="block w-full rounded-xl text-sm text-[#0F2942] bg-white border border-slate-300 px-3.5 py-2 focus:outline-none focus:ring-2 focus:border-[#E65100] focus:ring-[#E65100]/20"
                            />
                        </div>

                        <input type="hidden" name="customer[lat]" x-model="customer.lat" />
                        <input type="hidden" name="customer[lng]" x-model="customer.lng" />
                    </div>
                </x-card>

                {{-- Order Line Items --}}
                <x-card title="2. Cylinder &amp; Product Lines" subtitle="Uses today's active catalog prices">
                    <x-slot:actions>
                        <x-button type="button" variant="outline" size="xs" x-on:click="addItem()">
                            + Add Line
                        </x-button>
                    </x-slot:actions>

                    @error('items')
                        <p class="mb-3 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror

                    <div class="space-y-3">
                        <template x-for="(item, index) in items" :key="index">
                            <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center gap-3">
                                <div class="flex-1 min-w-0">
                                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Product</label>
                                    <select
                                        :name="`items[${index}][product_id]`"
                                        x-model="item.product_id"
                                        required
                                        class="block w-full rounded-xl text-sm text-[#0F2942] bg-white border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:border-[#E65100] focus:ring-[#E65100]/20"
                                    >
                                        <template x-for="product in products" :key="product.id">
                                            <option
                                                :value="String(product.id)"
                                                :selected="String(product.id) === String(item.product_id)"
                                                x-text="`${product.name} — ${formatMoney(product.price)} (${product.type_label})`"
                                            ></option>
                                        </template>
                                    </select>
                                </div>

                                <div class="w-full sm:w-28">
                                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Qty</label>
                                    <input
                                        :name="`items[${index}][quantity]`"
                                        type="number"
                                        min="1"
                                        max="100"
                                        x-model.number="item.quantity"
                                        required
                                        class="block w-full rounded-xl text-sm text-[#0F2942] bg-white border border-slate-300 px-3 py-2 tabular-nums focus:outline-none focus:ring-2 focus:border-[#E65100] focus:ring-[#E65100]/20"
                                    />
                                </div>

                                <div class="flex items-center justify-between sm:justify-end gap-3 sm:w-36 pt-1 sm:pt-4">
                                    <span class="text-sm font-bold text-[#0F2942] tabular-nums" x-text="formatMoney(lineTotal(item))"></span>
                                    <button
                                        type="button"
                                        x-on:click="removeItem(index)"
                                        x-show="items.length > 1"
                                        class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                        aria-label="Remove product line"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </x-card>
            </div>

            {{-- Right column: Rider + Summary --}}
            <div class="lg:col-span-4 space-y-3">
                <x-card title="3. Dispatch &amp; Notes">
                    <div class="space-y-4">
                        <x-select
                            name="rider_id"
                            label="Assign Delivery Rider (Optional)"
                            placeholder="Leave unassigned for now"
                        >
                            @foreach($riders as $rider)
                                <option value="{{ $rider->id }}" @selected((string) old('rider_id') === (string) $rider->id)>
                                    {{ $rider->name }} — {{ $rider->is_on_duty ? 'On duty' : 'Off duty' }} ({{ $rider->active_orders_count }} active)
                                </option>
                            @endforeach
                        </x-select>

                        <x-textarea
                            name="notes"
                            label="Order Notes"
                            rows="3"
                            placeholder="Call before arriving, gate instructions, cylinder brand preference…"
                        />
                    </div>
                </x-card>

                <x-card title="Order Summary">
                    <div class="space-y-3 text-sm">
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Subtotal</span>
                            <span class="font-semibold text-[#0F2942] tabular-nums" x-text="formatMoney(subtotal)"></span>
                        </div>

                        <div>
                            <label for="delivery_fee" class="block text-xs font-medium text-slate-600 mb-1">Delivery Fee ({{ config('gasdelivery.currency_symbol') }})</label>
                            <input
                                id="delivery_fee"
                                name="delivery_fee"
                                type="number"
                                step="0.01"
                                min="0"
                                x-model.number="deliveryFee"
                                class="block w-full rounded-xl text-sm text-[#0F2942] bg-white border border-slate-300 px-3 py-1.5 tabular-nums focus:outline-none focus:ring-2 focus:border-[#E65100] focus:ring-[#E65100]/20"
                            />
                        </div>

                        <div>
                            <label for="discount" class="block text-xs font-medium text-slate-600 mb-1">Discount ({{ config('gasdelivery.currency_symbol') }})</label>
                            <input
                                id="discount"
                                name="discount"
                                type="number"
                                step="0.01"
                                min="0"
                                x-model.number="discount"
                                class="block w-full rounded-xl text-sm text-[#0F2942] bg-white border border-slate-300 px-3 py-1.5 tabular-nums focus:outline-none focus:ring-2 focus:border-[#E65100] focus:ring-[#E65100]/20"
                            />
                        </div>

                        <div class="pt-3 border-t border-slate-200 flex items-center justify-between">
                            <span class="font-semibold text-[#0F2942]">Total Payable</span>
                            <span class="text-xl font-bold text-[#E65100] tabular-nums" x-text="formatMoney(total)"></span>
                        </div>

                        <div class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600 flex items-center justify-between">
                            <span>Empty cylinders expected</span>
                            <span class="font-bold text-[#0F2942] tabular-nums" x-text="emptyCylindersExpected"></span>
                        </div>
                    </div>

                    <div class="mt-5">
                        <x-button type="submit" variant="primary" size="lg" class="w-full">
                            Create Order
                        </x-button>
                    </div>
                </x-card>
            </div>
        </div>
    </form>
@endsection
