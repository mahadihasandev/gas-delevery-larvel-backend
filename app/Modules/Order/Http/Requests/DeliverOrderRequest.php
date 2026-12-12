<?php

namespace App\Modules\Order\Http\Requests;

use App\Core\Http\Requests\BaseFormRequest;
use App\Core\Support\Phone;
use App\Modules\Order\Enums\OrderPaymentStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Payment\Enums\PaymentMethod;
use App\Modules\Payment\Enums\PaymentStatus;
use Illuminate\Validation\Rule;

class DeliverOrderRequest extends BaseFormRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if ($this->filled('bkash_trx_id')) {
            $this->merge(['bkash_trx_id' => strtoupper(trim((string) $this->input('bkash_trx_id')))]);
        }

        if ($this->filled('bkash_sender')) {
            $this->merge(['bkash_sender' => Phone::normalize($this->input('bkash_sender'))]);
        }
    }

    public function rules(): array
    {
        $order = $this->resolveOrder();
        $existingPendingBkash = $order?->latestPayment
            && $order->latestPayment->method === PaymentMethod::Bkash
            && $order->latestPayment->status === PaymentStatus::PendingVerification
            ? $order->latestPayment
            : null;

        $alreadyPaid = $order?->payment_status === OrderPaymentStatus::Paid;
        $useExisting = $alreadyPaid || ($this->boolean('use_existing_payment') && $existingPendingBkash !== null);
        $isBkash = ! $useExisting && $this->input('payment_method') === PaymentMethod::Bkash->value;

        $uniqueTrx = Rule::unique('payments', 'bkash_trx_id');
        if ($existingPendingBkash !== null) {
            $uniqueTrx = $uniqueTrx->ignore($existingPendingBkash->id);
        }

        return [
            'use_existing_payment' => ['nullable', 'boolean'],
            'payment_method' => [Rule::requiredIf(! $useExisting), 'nullable', Rule::enum(PaymentMethod::class)],
            'amount' => [Rule::requiredIf(! $useExisting), 'nullable', 'numeric', $useExisting ? 'min:0' : 'min:1', 'max:1000000'],
            'bkash_trx_id' => [
                Rule::requiredIf($isBkash),
                'nullable',
                'string',
                'regex:/^[A-Z0-9]{8,12}$/',
                $uniqueTrx,
            ],
            'bkash_sender' => [Rule::requiredIf($isBkash), 'nullable', 'string', 'regex:'.Phone::PATTERN],
            'empty_cylinders_received' => ['nullable', 'integer', 'min:0', 'max:50'],
            'rider_notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'bkash_trx_id.required' => 'Enter the bKash transaction ID.',
            'bkash_trx_id.regex' => 'bKash transaction ID should be 8–12 letters/numbers.',
            'bkash_trx_id.unique' => 'This bKash transaction ID was already used for another order.',
            'bkash_sender.required' => 'Enter the bKash number the customer paid from.',
            'bkash_sender.regex' => 'Enter a valid bKash number (01XXXXXXXXX).',
        ];
    }

    private function resolveOrder(): ?Order
    {
        $code = $this->route('code');
        if (! is_string($code) || $this->user() === null) {
            return null;
        }

        return $this->user()->riderOrders()
            ->with('latestPayment')
            ->where('code', $code)
            ->first();
    }
}
