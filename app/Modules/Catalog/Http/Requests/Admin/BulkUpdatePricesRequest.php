<?php

namespace App\Modules\Catalog\Http\Requests\Admin;

use App\Core\Http\Requests\BaseFormRequest;

class BulkUpdatePricesRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'prices' => ['required', 'array', 'min:1'],
            'prices.*' => ['required', 'numeric', 'gt:0', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'prices.*.required' => 'Every product price is required.',
            'prices.*.numeric' => 'Prices must be valid numbers.',
            'prices.*.gt' => 'Prices must be greater than zero.',
        ];
    }
}
