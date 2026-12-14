@php
    $brandOptions = $brands->mapWithKeys(fn ($b) => [$b->id => $b->name . ($b->is_active ? '' : ' (Inactive)')])->all();
    $typeOptions = collect($types)->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all();
    $selectedType = old('type', isset($product) ? $product->type->value : 'refill');
@endphp

<div
    class="grid grid-cols-1 sm:grid-cols-2 gap-4"
    x-data="{ productType: @js($selectedType) }"
>
    <div>
        <label for="type" class="block text-xs font-semibold text-[#0F2942] mb-1.5">
            Product Type <span class="text-rose-500">*</span>
        </label>
        <select
            id="type"
            name="type"
            x-model="productType"
            required
            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#0F2942] focus:border-[#E65100] focus:ring-2 focus:ring-[#E65100]/20 outline-none transition"
        >
            @foreach ($typeOptions as $val => $lbl)
                <option value="{{ $val }}" @selected($selectedType === $val)>{{ $lbl }}</option>
            @endforeach
        </select>
        @error('type')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <x-select
        name="brand_id"
        label="Brand (Optional)"
        placeholder="No brand (e.g. generic accessory)"
        :options="$brandOptions"
        :selected="$product->brand_id ?? null"
    />

    <div class="sm:col-span-2">
        <x-input
            name="name"
            label="Product Name"
            :value="$product->name ?? ''"
            placeholder="e.g. Bashundhara 12 kg Refill"
            hint="SKU code is automatically generated from Product Name + Weight."
            required
        />
        @if(isset($product) && $product->sku)
            <p class="mt-1 text-xs text-slate-500">
                Current Auto SKU: <span class="font-mono font-semibold text-[#0F2942]">{{ $product->sku }}</span>
            </p>
        @endif
    </div>

    <x-input
        name="current_price"
        label="Current Price"
        type="number"
        step="0.01"
        min="0.01"
        :prefix="config('gasdelivery.currency_symbol')"
        :value="isset($product) ? (float) $product->current_price : ''"
        required
    />

    <div x-show="productType !== 'accessory'" x-cloak>
        <x-input
            name="size_kg"
            label="Cylinder Weight (kg)"
            type="number"
            step="0.1"
            min="0.1"
            :value="isset($product) && $product->size_kg !== null ? (float) $product->size_kg : ''"
            placeholder="e.g. 12, 35, 45"
        />
    </div>

    <x-input
        name="sort_order"
        label="Display Order (Optional)"
        type="number"
        min="0"
        :value="isset($product) ? $product->sort_order : ''"
        placeholder="Auto"
    />

    <div class="flex items-center pt-6">
        <label class="inline-flex items-center gap-2.5 text-sm font-medium text-[#0F2942] cursor-pointer">
            <input type="hidden" name="is_active" value="0">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked(old('is_active', $product->is_active ?? true))
                class="w-4 h-4 rounded border-slate-300 text-[#E65100] focus:ring-[#E65100]"
            />
            <span>Active (available for orders &amp; rider app)</span>
        </label>
    </div>

    <div class="sm:col-span-2">
        <x-input
            name="description"
            label="Short Description"
            :value="$product->description ?? ''"
            placeholder="Optional note (e.g. cylinder + gas + regulator)"
        />
    </div>

    <div class="sm:col-span-2 space-y-3 pt-2 border-t border-slate-100">
        <x-image-cropper-input
            name="image"
            label="পণ্যের ছবি (Product Image)"
            :max-kb="200"
            aspect="1:1"
            :existing-url="isset($product) ? $product->imageUrl() : null"
            hint="যেকোনো ছবি নির্বাচন করে ক্রপ করুন — স্বয়ংক্রিয়ভাবে 200 KB এর নিচে সেভ হবে।"
        />

        <x-input
            name="image_url"
            label="অথবা ছবির লিংক (Or Image URL — Optional)"
            :value="isset($product) && $product->image_path && ! str_starts_with($product->image_path, 'data:') ? $product->image_path : ''"
            placeholder="https://... or images/products/..."
        />

        @if(isset($product) && $product->imageUrl())
            <label class="inline-flex items-center gap-2 text-xs font-medium text-rose-700 cursor-pointer">
                <input type="checkbox" name="remove_image" value="1" class="w-4 h-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500" />
                <span>বর্তমান ছবি মুছে ফেলুন (Remove current product image)</span>
            </label>
        @endif
    </div>
</div>
