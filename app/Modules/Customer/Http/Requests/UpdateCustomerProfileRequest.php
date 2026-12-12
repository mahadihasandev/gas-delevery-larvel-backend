<?php

namespace App\Modules\Customer\Http\Requests;

use App\Core\Http\Requests\BaseFormRequest;
use App\Core\Support\Phone;
use Illuminate\Validation\Rule;

class UpdateCustomerProfileRequest extends BaseFormRequest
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
        $userId = $this->user()?->id;

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => [
                'required', 'string', 'regex:'.Phone::PATTERN,
                Rule::unique('users', 'phone')->ignore($userId),
            ],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'area' => ['nullable', 'string', 'max:100'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).',
        ];
    }
}
