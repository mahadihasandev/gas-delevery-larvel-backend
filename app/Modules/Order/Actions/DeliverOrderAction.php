<?php

namespace App\Modules\Order\Actions;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Services\FcmNotificationService;
use App\Models\User;
use App\Modules\Order\Enums\OrderPaymentStatus;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Payment\Enums\PaymentMethod;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use Illuminate\Support\Facades\DB;

/**
 * Rider completes the hand-over and records how the customer paid.
 * - If the order was already paid online or has a confirmed upfront bKash TrxID,
 *   delivery completes cleanly without creating a duplicate payment.
 * - If the customer switches from an unverified upfront bKash to Cash on delivery,
 *   the superseded unverified bKash record is automatically closed so it does not
 *   clog the admin verification queue.
 */
class DeliverOrderAction
{
    public function __construct(
        private readonly ?FcmNotificationService $fcm = null,
    ) {}

    /**
     * @param  array{
     *     use_existing_payment?: bool|null,
     *     payment_method?: string|null,
     *     amount?: float|int|string|null,
     *     bkash_trx_id?: string|null,
     *     bkash_sender?: string|null,
     *     empty_cylinders_received?: int|null,
     *     rider_notes?: string|null
     * }  $data
     */
    public function execute(Order $order, User $rider, array $data): Order
    {
        $delivered = DB::transaction(function () use ($order, $rider, $data): Order {
            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->with('latestPayment')->findOrFail($order->id);

            if ($order->status === OrderStatus::Delivered) {
                throw BusinessRuleException::because('This order is already delivered.');
            }

            if (! in_array($order->status, [OrderStatus::Assigned, OrderStatus::OutForDelivery], true)) {
                throw BusinessRuleException::because("A {$order->status->label()} order cannot be delivered.");
            }

            $alreadyPaid = $order->payment_status === OrderPaymentStatus::Paid;
            $existingPendingBkash = $order->latestPayment
                && $order->latestPayment->method === PaymentMethod::Bkash
                && $order->latestPayment->status === PaymentStatus::PendingVerification
                ? $order->latestPayment
                : null;

            $submittedTrx = strtoupper(trim((string) ($data['bkash_trx_id'] ?? '')));
            $matchesExistingPending = $existingPendingBkash !== null
                && (
                    ! empty($data['use_existing_payment'])
                    || (($data['payment_method'] ?? null) === PaymentMethod::Bkash->value && $submittedTrx === $existingPendingBkash->bkash_trx_id)
                );

            if ($alreadyPaid || $matchesExistingPending) {
                if ($existingPendingBkash !== null && $existingPendingBkash->collected_by === null) {
                    $existingPendingBkash->update(['collected_by' => $rider->id]);
                }

                $order->update([
                    'status' => OrderStatus::Delivered,
                    'delivered_at' => now(),
                    'out_for_delivery_at' => $order->out_for_delivery_at ?? now(),
                    'empty_cylinders_received' => $data['empty_cylinders_received'] ?? $order->empty_cylinders_expected,
                    'rider_notes' => $data['rider_notes'] ?? $order->rider_notes,
                ]);

                return $order->load(['customer', 'items', 'latestPayment']);
            }

            $method = PaymentMethod::from((string) ($data['payment_method'] ?? ''));
            $amount = round((float) ($data['amount'] ?? 0), 2);

            if ($amount <= 0) {
                throw BusinessRuleException::because('Collected amount must be greater than zero.');
            }

            // Close any superseded unverified upfront bKash payment so it never stays stuck in admin queue
            if ($existingPendingBkash !== null) {
                $existingPendingBkash->update([
                    'status' => PaymentStatus::Rejected,
                    'rejection_reason' => "Replaced by {$method->label()} payment at delivery",
                ]);
            }

            Payment::create([
                'order_id' => $order->id,
                'method' => $method,
                'amount' => $amount,
                'status' => $method === PaymentMethod::Cash
                    ? PaymentStatus::Collected
                    : PaymentStatus::PendingVerification,
                'bkash_trx_id' => $method === PaymentMethod::Bkash ? $submittedTrx : null,
                'bkash_sender' => $method === PaymentMethod::Bkash ? ($data['bkash_sender'] ?? null) : null,
                'collected_by' => $rider->id,
                'collected_at' => now(),
            ]);

            $order->update([
                'status' => OrderStatus::Delivered,
                'delivered_at' => now(),
                'out_for_delivery_at' => $order->out_for_delivery_at ?? now(),
                'payment_method' => $method,
                'payment_status' => $method === PaymentMethod::Cash
                    ? OrderPaymentStatus::Paid
                    : OrderPaymentStatus::PendingVerification,
                'amount_paid' => $method === PaymentMethod::Cash ? $amount : 0,
                'empty_cylinders_received' => $data['empty_cylinders_received'] ?? $order->empty_cylinders_expected,
                'rider_notes' => $data['rider_notes'] ?? null,
            ]);

            return $order->load(['customer', 'items', 'latestPayment']);
        });

        $this->notifyCustomer($delivered);

        return $delivered;
    }

    private function notifyCustomer(Order $order): void
    {
        $fcm = $this->fcm ?? app(FcmNotificationService::class);
        if (! $fcm->isConfigured()) {
            return;
        }

        $order->loadMissing('customer.user');
        $customerUser = $order->customer?->user;
        if ($customerUser === null) {
            return;
        }

        $fcm->sendToUser(
            $customerUser,
            "ডেলিভারি সম্পন্ন ({$order->code})",
            'আপনার গ্যাস সিলিন্ডার সফলভাবে ডেলিভারি সম্পন্ন হয়েছে। ধন্যবাদ!',
            [
                'type' => 'order_delivered',
                'order_code' => $order->code,
                'status' => OrderStatus::Delivered->value,
            ],
            'gas_delivery_order_updates'
        );
    }
}
