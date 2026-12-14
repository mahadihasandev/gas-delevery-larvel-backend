<?php

namespace App\Modules\Catalog\Http\Requests\Admin;

use App\Core\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rule;

class StoreBrandRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('brands', 'name')],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
