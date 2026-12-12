<?php

namespace App\Modules\Rider\Http\Requests\Admin;

use App\Core\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rules\Password;

class ResetRiderPasswordRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }
}
