@php
    $brandOptions = $brands->mapWithKeys(fn ($b) => [$b->id => $b->name . ($b->is_active ? '' : ' (Inactive)')])->all();
    $typeOptions = collect($types)->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all();
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <x-select
        name="type"
        label="Product Type"
        :options="$typeOptions"
        :selected="isset($product) ? $product->type->value : 'refill'"
        required
    />

    <x-select
        name="brand_id"
        label="Brand (Optional)"
        placeholder="No brand (e.g. generic accessory)"
        :options="$brandOptions"
        :selected="$product->brand_id ?? null"
    />

    <x-input
        name="name"
        label="Product Name"
        :value="$product->name ?? ''"
        placeholder="e.g. 12 kg Refill"
        required
    />

    <x-input
        name="sku"
        label="SKU Code"
        :value="$product->sku ?? ''"
        placeholder="e.g. BASHUNDHARA-12KG-REFILL"
        hint="Unique uppercase code (max 40 chars)"
        required
    />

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

    <x-input
        name="size_kg"
        label="Cylinder Size (kg)"
        type="number"
        step="0.1"
        min="0.1"
        :value="isset($product) && $product->size_kg !== null ? (float) $product->size_kg : ''"
        placeholder="Leave blank for accessories"
    />

    <x-input
        name="sort_order"
        label="Display Order"
        type="number"
        min="0"
        :value="$product->sort_order ?? 0"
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
</div>
