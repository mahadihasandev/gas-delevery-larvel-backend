<?php

namespace App\Modules\Catalog\Http\Requests\Admin;

use App\Core\Http\Requests\BaseFormRequest;
use App\Modules\Catalog\Enums\ProductType;
use Illuminate\Validation\Rule;

class StoreProductRequest extends BaseFormRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if ($this->filled('sku')) {
            $this->merge(['sku' => strtoupper((string) $this->input('sku'))]);
        }
    }

    public function rules(): array
    {
        return [
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')],
            'type' => ['required', Rule::enum(ProductType::class)],
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:40', Rule::unique('products', 'sku')],
            'size_kg' => ['nullable', 'numeric', 'min:0.1', 'max:500'],
            'description' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:200'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'current_price' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.max' => 'পণ্যের ছবি সর্বোচ্চ 200 KB এর কম হতে হবে (Product image must be under 200 KB).',
        ];
    }
}
