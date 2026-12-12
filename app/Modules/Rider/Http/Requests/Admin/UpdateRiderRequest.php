<?php

namespace App\Modules\Rider\Http\Requests\Admin;

use App\Core\Http\Requests\BaseFormRequest;
use App\Core\Support\Phone;
use App\Models\User;
use Illuminate\Validation\Rule;

class UpdateRiderRequest extends BaseFormRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'phone' => Phone::normalize($this->input('phone')),
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
        ]);
    }

    public function rules(): array
    {
        /** @var User $rider */
        $rider = $this->route('rider');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($rider->id)],
            'phone' => ['required', 'string', 'regex:'.Phone::PATTERN, Rule::unique('users', 'phone')->ignore($rider->id)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).',
        ];
    }
}
