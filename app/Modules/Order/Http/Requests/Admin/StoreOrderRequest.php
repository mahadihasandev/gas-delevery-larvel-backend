<?php

namespace App\Modules\Order\Http\Requests\Admin;

use App\Core\Http\Requests\BaseFormRequest;
use App\Core\Support\Phone;
use App\Modules\Auth\Enums\UserRole;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends BaseFormRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $customer = $this->input('customer');
        if (is_array($customer)) {
            $trimmed = array_map(fn ($value) => is_string($value) ? trim($value) : $value, $customer);
            $trimmed['phone'] = Phone::normalize($trimmed['phone'] ?? null);
            if (array_key_exists('alt_phone', $trimmed)) {
                $trimmed['alt_phone'] = Phone::normalize($trimmed['alt_phone']);
            }
            $this->merge(['customer' => $trimmed]);
        }
    }

    public function rules(): array
    {
        return [
            'customer' => ['required', 'array'],
            'customer.phone' => ['required', 'string', 'regex:'.Phone::PATTERN],
            'customer.name' => ['required', 'string', 'max:255'],
            'customer.alt_phone' => ['nullable', 'string', 'regex:'.Phone::PATTERN],
            'customer.address' => ['required', 'string', 'max:1000'],
            'customer.area' => ['nullable', 'string', 'max:100'],
            'customer.landmark' => ['nullable', 'string', 'max:255'],
            'customer.lat' => ['nullable', 'numeric', 'between:-90,90'],
            'customer.lng' => ['nullable', 'numeric', 'between:-180,180'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required', 'integer',
                Rule::exists('products', 'id')->where('is_active', true),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'delivery_fee' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'rider_id' => [
                'nullable', 'integer',
                Rule::exists('users', 'id')->where('role', UserRole::Rider->value)->where('is_active', true),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'customer.phone.regex' => 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).',
            'customer.alt_phone.regex' => 'Enter a valid alternate mobile number (01XXXXXXXXX).',
            'items.min' => 'Add at least one product to the order.',
        ];
    }
}
