<?php

namespace App\Modules\Auth\Http\Requests;

use App\Core\Http\Requests\BaseFormRequest;
use App\Core\Support\Phone;

class GoogleAuthRequest extends BaseFormRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if ($this->filled('phone')) {
            $this->merge(['phone' => Phone::normalize($this->input('phone'))]);
        }
    }

    public function rules(): array
    {
        return [
            'id_token' => ['required', 'string', 'min:20'],
            'device_name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'regex:'.Phone::PATTERN],
        ];
    }
}
