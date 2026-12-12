<?php

namespace App\Modules\Order\Http\Requests;

use App\Core\Http\Requests\BaseFormRequest;
use App\Core\Support\Phone;
use App\Modules\Payment\Enums\PaymentMethod;
use Illuminate\Validation\Rule;

class StoreCustomerOrderRequest extends BaseFormRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $merges = [];
        if ($this->filled('phone')) {
            $merges['phone'] = Phone::normalize($this->input('phone'));
        }
        if ($this->filled('bkash_trx_id')) {
            $merges['bkash_trx_id'] = strtoupper(trim((string) $this->input('bkash_trx_id')));
        }
        if ($this->filled('bkash_sender')) {
            $merges['bkash_sender'] = Phone::normalize($this->input('bkash_sender'));
        }
        if ($merges !== []) {
            $this->merge($merges);
        }
    }

    public function rules(): array
    {
        $hasBkashTrx = $this->input('payment_method') === PaymentMethod::Bkash->value && $this->filled('bkash_trx_id');

        return [
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'bkash_trx_id' => [
                'nullable', 'string', 'regex:/^[A-Z0-9]{8,12}$/',
                Rule::unique('payments', 'bkash_trx_id'),
            ],
            'bkash_sender' => [
                Rule::requiredIf($hasBkashTrx), 'nullable', 'string', 'regex:'.Phone::PATTERN,
            ],
            'phone' => ['required', 'string', 'regex:'.Phone::PATTERN],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'area' => ['nullable', 'string', 'max:100'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).',
            'bkash_trx_id.regex' => 'bKash TrxID should be 8–12 letters/numbers.',
            'bkash_trx_id.unique' => 'This bKash TrxID has already been used.',
            'bkash_sender.required' => 'Enter the bKash sender number.',
            'bkash_sender.regex' => 'Enter a valid bKash number (01XXXXXXXXX).',
        ];
    }
}
