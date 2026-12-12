<?php

namespace App\Modules\Order\Http\Requests\Admin;

use App\Core\Http\Requests\BaseFormRequest;

class CancelOrderRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }
}
