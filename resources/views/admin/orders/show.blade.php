@extends('layouts.admin')

@section('title', 'Order '.$order->code)

@php
    use App\Core\Support\Money;
    use App\Modules\Order\Enums\OrderStatus;
    use App\Modules\Payment\Enums\PaymentMethod;
    use App\Modules\Payment\Enums\PaymentStatus;
@endphp

@section('content')
    <x-page-header
        :title="'Order ' . $order->code"
        :subtitle="'Placed on ' . $order->created_at->format('d M Y, h:i A') . ($order->creator ? ' by ' . $order->creator->name : '')"
        :back-url="route('admin.orders.index')"
        back-label="All orders"
    >
        <x-slot:actions>
            <x-badge :enum="$order->status" size="md" :dot="true" />
            <x-badge :enum="$order->payment_status" size="md" />
        </x-slot:actions>
    </x-page-header>

    {{-- Status Timeline --}}
    <x-card class="mb-3">
        @php
            $timeline = [
                ['label' => 'Order Placed', 'time' => $order->created_at, 'done' => true],
                ['label' => 'Rider Assigned', 'time' => $order->assigned_at, 'done' => $order->assigned_at !== null],
                ['label' => 'Out for Delivery', 'time' => $order->out_for_delivery_at, 'done' => $order->out_for_delivery_at !== null],
                $order->status === OrderStatus::Cancelled
                    ? ['label' => 'Cancelled', 'time' => $order->cancelled_at, 'done' => true, 'cancelled' => true]
                    : ['label' => 'Delivered', 'time' => $order->delivered_at, 'done' => $order->delivered_at !== null],
            ];
        @endphp

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @foreach($timeline as $step)
                <div class="flex items-start gap-3">
                    <div @class([
                        'w-8 h-8 rounded-full flex items-center justify-center shrink-0 text-xs font-bold',
                        'bg-rose-100 text-rose-700 ring-2 ring-rose-500/30' => ! empty($step['cancelled']),
                        'bg-emerald-100 text-emerald-700 ring-2 ring-emerald-500/20' => empty($step['cancelled']) && $step['done'],
                        'bg-slate-100 text-slate-400' => empty($step['cancelled']) && ! $step['done'],
                    ])>
                        @if(! empty($step['cancelled']))
                            ✕
                        @elseif($step['done'])
                            ✓
                        @else
                            {{ $loop->iteration }}
                        @endif
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-[#0F2942]">{{ $step['label'] }}</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            {{ $step['time'] ? $step['time']->format('d M, h:i A') : 'Pending' }}
                        </p>
                    </div>
                </div>
            @endforeach
        </div>

        @if($order->status === OrderStatus::Cancelled && $order->cancel_reason)
            <div class="mt-4 pt-3 border-t border-slate-100 text-xs text-rose-700">
                <span class="font-semibold">Cancellation reason:</span> {{ $order->cancel_reason }}
            </div>
        @endif
    </x-card>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
        {{-- Left column: Items + Payments --}}
        <div class="lg:col-span-8 space-y-3">
            <x-card title="Order Items" :padding="false">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3 text-left">Product</th>
                                <th class="px-4 py-3 text-left">Type</th>
                                <th class="px-4 py-3 text-right">Unit Price</th>
                                <th class="px-4 py-3 text-right">Qty</th>
                                <th class="px-5 py-3 text-right">Line Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($order->items as $item)
                                <tr>
                                    <td class="px-5 py-3.5 font-medium text-[#0F2942]">{{ $item->product_name }}</td>
                                    <td class="px-4 py-3.5">
                                        <x-badge color="slate" size="xs">{{ $item->product_type->label() }}</x-badge>
                                    </td>
                                    <td class="px-4 py-3.5 text-right tabular-nums text-slate-600">{{ Money::format($item->unit_price) }}</td>
                                    <td class="px-4 py-3.5 text-right tabular-nums font-medium">{{ $item->quantity }}</td>
                                    <td class="px-5 py-3.5 text-right tabular-nums font-semibold text-[#0F2942]">{{ Money::format($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-slate-50/70 text-sm border-t border-slate-200">
                            <tr>
                                <td colspan="4" class="px-5 py-2 text-right text-slate-600">Subtotal</td>
                                <td class="px-5 py-2 text-right font-medium tabular-nums">{{ Money::format($order->subtotal) }}</td>
                            </tr>
                            @if((float) $order->delivery_fee > 0)
                                <tr>
                                    <td colspan="4" class="px-5 py-1.5 text-right text-slate-600">Delivery fee</td>
                                    <td class="px-5 py-1.5 text-right font-medium tabular-nums">{{ Money::format($order->delivery_fee) }}</td>
                                </tr>
                            @endif
                            @if((float) $order->discount > 0)
                                <tr>
                                    <td colspan="4" class="px-5 py-1.5 text-right text-emerald-700">Discount</td>
                                    <td class="px-5 py-1.5 text-right font-medium text-emerald-700 tabular-nums">-{{ Money::format($order->discount) }}</td>
                                </tr>
                            @endif
                            <tr class="border-t border-slate-200">
                                <td colspan="4" class="px-5 py-3 text-right font-bold text-[#0F2942]">Total</td>
                                <td class="px-5 py-3 text-right text-base font-bold text-[#E65100] tabular-nums">{{ Money::format($order->total) }}</td>
                            </tr>
                            <tr>
                                <td colspan="4" class="px-5 py-2 text-right text-xs text-slate-500">
                                    Empty cylinders (expected / received)
                                </td>
                                <td class="px-5 py-2 text-right text-xs font-semibold text-[#0F2942] tabular-nums">
                                    {{ $order->empty_cylinders_expected }} / {{ $order->empty_cylinders_received ?? '—' }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </x-card>

            {{-- Payment info --}}
            <x-card title="Payments" subtitle="Collected amount: {{ Money::format($order->amount_paid) }} · Due: {{ Money::format($order->amountDue()) }}">
                @if($order->payments->isEmpty())
                    <p class="text-sm text-slate-500">No payment recorded yet. Payment is recorded by the rider upon delivery.</p>
                @else
                    <div class="space-y-3">
                        @foreach($order->payments as $payment)
                            <div class="rounded-xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="space-y-1 text-sm">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-bold text-[#0F2942]">{{ $payment->method->label() }}</span>
                                        <span class="font-bold text-[#0F2942] tabular-nums">{{ Money::format($payment->amount) }}</span>
                                        <x-badge :enum="$payment->status" size="xs" />
                                    </div>
                                    @if($payment->method === PaymentMethod::Bkash)
                                        <div class="text-xs text-slate-600 flex flex-wrap items-center gap-3">
                                            <span>TrxID: <code class="px-1.5 py-0.5 bg-slate-100 rounded font-mono font-semibold">{{ $payment->bkash_trx_id }}</code></span>
                                            @if($payment->bkash_sender)
                                                <span>From: <x-phone-link :phone="$payment->bkash_sender" /></span>
                                            @endif
                                        </div>
                                    @endif
                                    <div class="text-xs text-slate-500">
                                        Collected {{ $payment->collected_at?->format('d M Y, h:i A') }}
                                        @if($payment->collector) by {{ $payment->collector->name }} @endif
                                        @if($payment->verifier)
                                            · Reviewed by {{ $payment->verifier->name }} ({{ $payment->verified_at?->format('d M, h:i A') }})
                                        @endif
                                    </div>
                                    @if($payment->rejection_reason)
                                        <p class="text-xs text-rose-700 font-medium">Rejection reason: {{ $payment->rejection_reason }}</p>
                                    @endif
                                </div>

                                @if($payment->method === PaymentMethod::Bkash && $payment->status === PaymentStatus::PendingVerification && auth()->user()->hasPermission('payments.verify'))
                                    <div class="flex items-center gap-2 shrink-0">
                                        <form method="POST" action="{{ route('admin.payments.verify', $payment) }}">
                                            @csrf
                                            <x-button type="submit" variant="success" size="sm">Verify bKash</x-button>
                                        </form>
                                        <x-button
                                            type="button"
                                            variant="danger"
                                            size="sm"
                                            x-data
                                            x-on:click="$dispatch('open-modal', 'reject-payment-{{ $payment->id }}')"
                                        >
                                            Reject
                                        </x-button>
                                    </div>

                                    <x-modal name="reject-payment-{{ $payment->id }}" title="Reject bKash Payment" subtitle="TrxID: {{ $payment->bkash_trx_id }}">
                                        <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="space-y-4">
                                            @csrf
                                            <x-input
                                                name="rejection_reason"
                                                label="Reason for rejection"
                                                placeholder="e.g. TrxID not found in bKash merchant statement"
                                                required
                                            />
                                            <div class="flex justify-end gap-2">
                                                <x-button type="button" variant="outline" x-on:click="$dispatch('close-modal', 'reject-payment-{{ $payment->id }}')">Cancel</x-button>
                                                <x-button type="submit" variant="danger">Confirm Reject</x-button>
                                            </div>
                                        </form>
                                    </x-modal>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        {{-- Right column: Customer, Rider, Actions --}}
        <div class="lg:col-span-4 space-y-3">
            <x-card title="Customer &amp; Delivery">
                <div class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <a href="{{ route('admin.customers.show', $order->customer) }}" class="font-bold text-[#0F2942] hover:text-[#E65100] text-base">
                            {{ $order->customer->name }}
                        </a>
                        <a href="{{ route('admin.customers.show', $order->customer) }}" class="text-xs font-medium text-[#E65100] hover:underline">
                            Profile →
                        </a>
                    </div>
                    <div>
                        <x-phone-link :phone="$order->customer->phone" />
                    </div>
                    @if($order->customer->user)
                        <div class="pt-2 border-t border-slate-100 space-y-1.5 text-xs">
                            <div class="flex items-center gap-2">
                                @if($order->customer->user->google_avatar_url)
                                    <img
                                        src="{{ $order->customer->user->google_avatar_url }}"
                                        alt="{{ $order->customer->name }}"
                                        class="w-6 h-6 rounded-full object-cover ring-1 ring-slate-200 shrink-0"
                                        referrerpolicy="no-referrer"
                                    />
                                @endif
                                <span class="text-slate-600 truncate">{{ $order->customer->user->email }}</span>
                            </div>
                            <x-google-auth-badge :user="$order->customer->user" :show-push="true" :show-id="true" />
                        </div>
                    @endif
                    <div class="pt-2 border-t border-slate-100 text-xs text-slate-600 space-y-1">
                        <p class="font-semibold text-[#0F2942]">Delivery Address</p>
                        <p>{{ $order->delivery_address }}</p>
                        @if($order->delivery_area)
                            <p><span class="text-slate-400">Area:</span> {{ $order->delivery_area }}</p>
                        @endif
                        @if($order->delivery_landmark)
                            <p><span class="text-slate-400">Landmark:</span> {{ $order->delivery_landmark }}</p>
                        @endif
                    </div>
                    @if($order->notes)
                        <div class="pt-2 border-t border-slate-100 text-xs text-slate-600">
                            <p class="font-semibold text-[#0F2942]">Order Notes</p>
                            <p class="mt-0.5">{{ $order->notes }}</p>
                        </div>
                    @endif
                    @if($order->rider_notes)
                        <div class="pt-2 border-t border-slate-100 text-xs text-slate-600">
                            <p class="font-semibold text-[#0F2942]">Rider Notes</p>
                            <p class="mt-0.5">{{ $order->rider_notes }}</p>
                        </div>
                    @endif
                </div>
            </x-card>

            <x-card title="Rider Assignment">
                @if($order->rider)
                    <div class="mb-4 p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                        <div>
                            <a href="{{ route('admin.riders.show', $order->rider) }}" class="font-bold text-sm text-[#0F2942] hover:text-[#E65100]">
                                {{ $order->rider->name }}
                            </a>
                            <div class="mt-0.5 text-xs">
                                <x-phone-link :phone="$order->rider->phone" />
                            </div>
                        </div>
                        <a href="{{ route('admin.riders.show', $order->rider) }}" class="text-xs font-medium text-[#E65100] hover:underline">
                            Rider →
                        </a>
                    </div>
                @else
                    <p class="mb-4 text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">
                        No rider assigned yet.
                    </p>
                @endif

                @if($order->status->canTransitionTo(OrderStatus::Assigned))
                    @if(auth()->user()->hasPermission('orders.assign'))
                        <form method="POST" action="{{ route('admin.orders.assign', $order) }}" class="space-y-3">
                            @csrf
                            <x-select
                                name="rider_id"
                                :label="$order->rider ? 'Reassign Rider' : 'Assign Rider'"
                                placeholder="Select a rider"
                                required
                            >
                                @foreach($riders as $rider)
                                    <option value="{{ $rider->id }}" @selected((string) old('rider_id', $order->rider_id) === (string) $rider->id)>
                                        {{ $rider->name }} — {{ $rider->is_on_duty ? 'On duty' : 'Off duty' }} ({{ $rider->active_orders_count }} active)
                                    </option>
                                @endforeach
                            </x-select>
                            <x-button type="submit" variant="secondary" class="w-full">
                                {{ $order->rider ? 'Reassign Order' : 'Assign Rider' }}
                            </x-button>
                        </form>
                    @else
                        <p class="text-xs text-slate-500">You do not have permission to assign or reassign delivery boys.</p>
                    @endif
                @endif
            </x-card>

            @if($order->status->canTransitionTo(OrderStatus::Cancelled) && auth()->user()->hasPermission('orders.cancel'))
                <x-card title="Danger Zone">
                    <p class="text-xs text-slate-500 mb-3">Cancel this order if the customer called back or delivery cannot be fulfilled.</p>
                    <x-button
                        type="button"
                        variant="danger"
                        class="w-full"
                        x-data
                        x-on:click="$dispatch('open-modal', 'cancel-order-modal')"
                    >
                        Cancel Order
                    </x-button>

                    <x-modal name="cancel-order-modal" title="Cancel Order {{ $order->code }}" subtitle="This cannot be undone.">
                        <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="space-y-4">
                            @csrf
                            <x-input
                                name="reason"
                                label="Cancellation Reason"
                                placeholder="e.g. Customer cancelled by phone"
                                required
                            />
                            <div class="flex justify-end gap-2">
                                <x-button type="button" variant="outline" x-on:click="$dispatch('close-modal', 'cancel-order-modal')">Keep Order</x-button>
                                <x-button type="submit" variant="danger">Confirm Cancellation</x-button>
                            </div>
                        </form>
                    </x-modal>
                </x-card>
            @endif
        </div>
    </div>
@endsection
