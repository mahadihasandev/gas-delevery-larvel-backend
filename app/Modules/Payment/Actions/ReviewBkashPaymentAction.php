<?php

namespace App\Modules\Payment\Actions;

use App\Core\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Modules\Order\Enums\OrderPaymentStatus;
use App\Modules\Payment\Enums\PaymentMethod;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use Illuminate\Support\Facades\DB;

/** Admin confirms (or rejects) a bKash TrxID after checking the merchant/personal account. */
class ReviewBkashPaymentAction
{
    public function verify(Payment $payment, User $admin): Payment
    {
        return $this->review($payment, $admin, approved: true);
    }

    public function reject(Payment $payment, User $admin, string $reason): Payment
    {
        return $this->review($payment, $admin, approved: false, reason: $reason);
    }

    private function review(Payment $payment, User $admin, bool $approved, ?string $reason = null): Payment
    {
        if ($payment->method !== PaymentMethod::Bkash) {
            throw BusinessRuleException::because('Only bKash payments need verification.');
        }

        if ($payment->status !== PaymentStatus::PendingVerification) {
            throw BusinessRuleException::because('This payment has already been reviewed.');
        }

        return DB::transaction(function () use ($payment, $admin, $approved, $reason): Payment {
            $payment->update([
                'status' => $approved ? PaymentStatus::Verified : PaymentStatus::Rejected,
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'rejection_reason' => $approved ? null : $reason,
            ]);

            $payment->order()->update([
                'payment_status' => $approved ? OrderPaymentStatus::Paid->value : OrderPaymentStatus::Rejected->value,
                'amount_paid' => $approved ? $payment->amount : 0,
            ]);

            return $payment;
        });
    }
}
