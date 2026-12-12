<?php

namespace App\Modules\Payment\Http\Requests\Admin;

use App\Core\Http\Requests\BaseFormRequest;

class RejectBkashPaymentRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }
}
