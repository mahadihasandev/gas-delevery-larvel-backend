<?php

namespace App\Modules\Payment\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Payment\Actions\ReviewBkashPaymentAction;
use App\Modules\Payment\Enums\PaymentMethod;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Http\Requests\Admin\RejectBkashPaymentRequest;
use App\Modules\Payment\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'history' ? 'history' : 'queue';
        $search = trim((string) $request->query('search', ''));
        $method = $request->query('method');
        $status = $request->query('status');

        $pendingCount = Payment::query()->pendingBkash()->count();

        if ($tab === 'queue') {
            $payments = Payment::query()
                ->pendingBkash()
                ->with([
                    'order:id,code,customer_id,total',
                    'order.customer:id,name,phone',
                    'collector:id,name,phone',
                ])
                ->latest('collected_at')
                ->paginate(15)
                ->withQueryString();
        } else {
            $query = Payment::query()
                ->where('status', '!=', PaymentStatus::PendingVerification->value)
                ->with([
                    'order:id,code,customer_id,total',
                    'order.customer:id,name,phone',
                    'collector:id,name,phone',
                    'verifier:id,name',
                    'settlement:id,settled_at',
                ]);

            if (filled($method) && PaymentMethod::tryFrom((string) $method) !== null) {
                $query->where('method', (string) $method);
            }

            if (filled($status) && PaymentStatus::tryFrom((string) $status) !== null) {
                $query->where('status', (string) $status);
            }

            if ($search !== '') {
                $query->where(function ($q) use ($search): void {
                    $q->where('bkash_trx_id', 'like', "%{$search}%")
                        ->orWhere('bkash_sender', 'like', "%{$search}%")
                        ->orWhereHas('order', fn ($oq) => $oq->where('code', 'like', "%{$search}%"));
                });
            }

            $payments = $query->latest('id')->paginate(15)->withQueryString();
        }

        return view('admin.payments.index', [
            'tab' => $tab,
            'payments' => $payments,
            'pendingCount' => $pendingCount,
            'methods' => PaymentMethod::cases(),
            'statuses' => [PaymentStatus::Collected, PaymentStatus::Verified, PaymentStatus::Rejected],
            'filters' => [
                'search' => $search,
                'method' => $method,
                'status' => $status,
            ],
        ]);
    }

    public function verify(Request $request, Payment $payment, ReviewBkashPaymentAction $action): RedirectResponse
    {
        $action->verify($payment, $request->user());

        return back()->with('success', "bKash payment {$payment->bkash_trx_id} verified.");
    }

    public function reject(RejectBkashPaymentRequest $request, Payment $payment, ReviewBkashPaymentAction $action): RedirectResponse
    {
        $action->reject($payment, $request->user(), $request->validated('rejection_reason'));

        return back()->with('success', "bKash payment {$payment->bkash_trx_id} rejected.");
    }
}
