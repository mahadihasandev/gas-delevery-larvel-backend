<?php

namespace App\Modules\Rider\Http\Requests\Admin;

use App\Core\Http\Requests\BaseFormRequest;

class SettleRiderCashRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
