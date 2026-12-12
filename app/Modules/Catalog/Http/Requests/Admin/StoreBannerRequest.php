<?php

namespace App\Modules\Catalog\Http\Requests\Admin;

use App\Core\Http\Requests\BaseFormRequest;

class StoreBannerRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'tag' => ['nullable', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:140'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'cta_label' => ['nullable', 'string', 'max:60'],
            'action_type' => ['required', 'in:refill,package,accessories,orders,none'],
            'image' => ['required_without:image_url', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'image_url' => ['required_without:image', 'nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
