<?php

namespace App\Modules\Customer\Http\Requests\Admin;

use App\Core\Http\Requests\BaseFormRequest;
use App\Core\Support\Phone;
use App\Modules\Customer\Models\Customer;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends BaseFormRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'phone' => Phone::normalize($this->input('phone')),
            'alt_phone' => Phone::normalize($this->input('alt_phone')),
        ]);
    }

    public function rules(): array
    {
        /** @var Customer $customer */
        $customer = $this->route('customer');

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:'.Phone::PATTERN, Rule::unique('customers', 'phone')->ignore($customer->id)],
            'alt_phone' => ['nullable', 'string', 'regex:'.Phone::PATTERN],
            'address' => ['required', 'string', 'max:1000'],
            'area' => ['nullable', 'string', 'max:100'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).',
            'alt_phone.regex' => 'Enter a valid alternate mobile number (01XXXXXXXXX).',
        ];
    }
}
