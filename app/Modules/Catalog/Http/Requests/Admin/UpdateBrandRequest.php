<?php

namespace App\Modules\Catalog\Http\Requests\Admin;

use App\Core\Http\Requests\BaseFormRequest;
use App\Modules\Catalog\Models\Brand;
use Illuminate\Validation\Rule;

class UpdateBrandRequest extends BaseFormRequest
{
    public function rules(): array
    {
        /** @var Brand $brand */
        $brand = $this->route('brand');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('brands', 'name')->ignore($brand->id)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
