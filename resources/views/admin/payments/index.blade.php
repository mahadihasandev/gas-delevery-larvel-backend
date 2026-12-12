@extends('layouts.admin')

@section('title', 'bKash & Payment Verification')

@php
    use App\Core\Support\Money;
    use App\Modules\Payment\Enums\PaymentMethod;
@endphp

@section('content')
    <x-page-header
        title="পেমেন্ট ও বিকাশ যাচাইকরণ (Payments &amp; bKash Verification)"
        subtitle="রাইডারদের জমা দেওয়া বিকাশ TrxID যাচাই করুন এবং পেমেন্ট ইতিহাস দেখুন।"
    />

    {{-- Tabs --}}
    <div class="mb-5 border-b border-slate-200 flex items-center gap-6 text-sm font-semibold">
        <a
            href="{{ route('admin.payments.index', ['tab' => 'queue']) }}"
            @class([
                'pb-3 border-b-2 transition flex items-center gap-2',
                'border-[#E65100] text-[#E65100]' => $tab === 'queue',
                'border-transparent text-slate-500 hover:text-[#0F2942]' => $tab !== 'queue',
            ])
        >
            <span>যাচাই তালিকা (Verification Queue)</span>
            @if($pendingCount > 0)
                <span class="px-2 py-0.5 text-[11px] font-bold rounded-full bg-[#E65100] text-white">{{ $pendingCount }}</span>
            @endif
        </a>
        <a
            href="{{ route('admin.payments.index', ['tab' => 'history']) }}"
            @class([
                'pb-3 border-b-2 transition',
                'border-[#E65100] text-[#E65100]' => $tab === 'history',
                'border-transparent text-slate-500 hover:text-[#0F2942]' => $tab !== 'history',
            ])
        >
            পেমেন্ট ইতিহাস (Payment History)
        </a>
    </div>

    @if($tab === 'queue')
        <x-card :padding="false">
            @if($payments->isEmpty())
                <x-empty-state
                    title="Verification queue is clear"
                    description="All bKash payments collected by riders have been verified or rejected."
                >
                    <x-button :href="route('admin.payments.index', ['tab' => 'history'])" variant="outline" size="sm">
                        View Payment History
                    </x-button>
                </x-empty-state>
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5 text-left">বিকাশ (bKash TrxID)</th>
                                <th class="px-4 py-3.5 text-left">প্রেরক (Sender)</th>
                                <th class="px-4 py-3.5 text-right">টাকা (Amount)</th>
                                <th class="px-4 py-3.5 text-left">অর্ডার ও কাস্টমার</th>
                                <th class="px-4 py-3.5 text-left">রাইডার (Rider)</th>
                                <th class="px-4 py-3.5 text-left">সময় (Submitted)</th>
                                <th class="px-5 py-3.5 text-right">কার্যক্রম (Actions)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($payments as $payment)
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="px-2.5 py-1 rounded-lg bg-pink-50 text-pink-900 font-mono font-bold text-xs ring-1 ring-pink-200">
                                            {{ $payment->bkash_trx_id }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                                        <x-phone-link :phone="$payment->bkash_sender" />
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-right font-bold text-[#0F2942] tabular-nums">
                                        {{ Money::format($payment->amount) }}
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <a href="{{ route('admin.orders.show', $payment->order) }}" class="font-semibold text-[#E65100] hover:underline">
                                            {{ $payment->order->code }}
                                        </a>
                                        <div class="text-xs text-slate-500">{{ $payment->order->customer->name }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                                        @if($payment->collector)
                                            <a href="{{ route('admin.riders.show', $payment->collector) }}" class="font-medium text-[#0F2942] hover:text-[#E65100]">
                                                {{ $payment->collector->name }}
                                            </a>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-xs text-slate-500">
                                        <div>{{ $payment->collected_at?->format('d M, h:i A') }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $payment->collected_at?->diffForHumans() }}</div>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                        @if(auth()->user()->hasPermission('payments.verify'))
                                            <div class="inline-flex items-center gap-2">
                                                <form method="POST" action="{{ route('admin.payments.verify', $payment) }}">
                                                    @csrf
                                                    <x-button type="submit" variant="success" size="xs">Verify</x-button>
                                                </form>
                                                <x-button
                                                    type="button"
                                                    variant="danger"
                                                    size="xs"
                                                    x-data
                                                    x-on:click="$dispatch('open-modal', 'reject-bkash-{{ $payment->id }}')"
                                                >
                                                    Reject
                                                </x-button>
                                            </div>
                                        @else
                                            <span class="text-xs text-slate-400">Read only</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile cards --}}
                <div class="md:hidden divide-y divide-slate-100">
                    @foreach($payments as $payment)
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="px-2.5 py-1 rounded-lg bg-pink-50 text-pink-900 font-mono font-bold text-xs ring-1 ring-pink-200">
                                        {{ $payment->bkash_trx_id }}
                                    </span>
                                    <p class="mt-1.5 text-xs text-slate-500">
                                        Order <a href="{{ route('admin.orders.show', $payment->order) }}" class="font-semibold text-[#E65100]">{{ $payment->order->code }}</a>
                                        · {{ $payment->order->customer->name }}
                                    </p>
                                </div>
                                <span class="font-bold text-sm text-[#0F2942] tabular-nums">{{ Money::format($payment->amount) }}</span>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                                <x-phone-link :phone="$payment->bkash_sender" />
                                <span>Rider: {{ $payment->collector?->name ?? '—' }}</span>
                                <span>{{ $payment->collected_at?->diffForHumans() }}</span>
                            </div>

                            @if(auth()->user()->hasPermission('payments.verify'))
                                <div class="flex items-center justify-end gap-2 pt-1">
                                    <x-button
                                        type="button"
                                        variant="danger"
                                        size="xs"
                                        x-data
                                        x-on:click="$dispatch('open-modal', 'reject-bkash-{{ $payment->id }}')"
                                    >
                                        Reject
                                    </x-button>
                                    <form method="POST" action="{{ route('admin.payments.verify', $payment) }}">
                                        @csrf
                                        <x-button type="submit" variant="success" size="xs">Verify Payment</x-button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if($payments->hasPages())
                    <div class="px-5 py-4 border-t border-slate-100">
                        {{ $payments->links() }}
                    </div>
                @endif
            @endif
        </x-card>

        {{-- Reject modals --}}
        @foreach($payments as $payment)
            <x-modal
                name="reject-bkash-{{ $payment->id }}"
                title="Reject bKash Payment"
                subtitle="TrxID: {{ $payment->bkash_trx_id }} · Amount: {{ Money::format($payment->amount) }}"
            >
                <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="space-y-4">
                    @csrf
                    <x-input
                        name="rejection_reason"
                        label="Rejection Reason"
                        placeholder="e.g. Transaction ID not found or amount mismatch"
                        required
                    />
                    <div class="flex justify-end gap-2">
                        <x-button type="button" variant="outline" x-on:click="$dispatch('close-modal', 'reject-bkash-{{ $payment->id }}')">Cancel</x-button>
                        <x-button type="submit" variant="danger">Confirm Rejection</x-button>
                    </div>
                </form>
            </x-modal>
        @endforeach
    @else
        {{-- History filters --}}
        <x-card class="mb-3">
            <form method="GET" action="{{ route('admin.payments.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <input type="hidden" name="tab" value="history" />
                <x-input name="search" label="Search" :value="$filters['search']" placeholder="TrxID, sender, or order code" />
                <x-select
                    name="method"
                    label="Method"
                    placeholder="All methods"
                    :selected="$filters['method']"
                    :options="collect($methods)->mapWithKeys(fn ($m) => [$m->value => $m->label()])->all()"
                />
                <x-select
                    name="status"
                    label="Status"
                    placeholder="All statuses"
                    :selected="$filters['status']"
                    :options="collect($statuses)->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()"
                />
                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary" class="flex-1">Filter</x-button>
                    @if(array_filter($filters))
                        <x-button :href="route('admin.payments.index', ['tab' => 'history'])" variant="outline">Reset</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            @if($payments->isEmpty())
                <x-empty-state title="No payment history found" description="Completed cash and reviewed bKash payments will appear here." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3 text-left">Order</th>
                                <th class="px-4 py-3 text-left">Method / Details</th>
                                <th class="px-4 py-3 text-right">Amount</th>
                                <th class="px-4 py-3 text-left">Status</th>
                                <th class="px-4 py-3 text-left">Rider</th>
                                <th class="px-5 py-3 text-left">Review / Settlement</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($payments as $payment)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <a href="{{ route('admin.orders.show', $payment->order) }}" class="font-semibold text-[#E65100] hover:underline">
                                            {{ $payment->order->code }}
                                        </a>
                                        <div class="text-xs text-slate-500">{{ $payment->order->customer->name }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 text-xs">
                                        <span class="font-semibold text-[#0F2942]">{{ $payment->method->label() }}</span>
                                        @if($payment->method === PaymentMethod::Bkash)
                                            <div class="text-slate-500 mt-0.5">
                                                <code>{{ $payment->bkash_trx_id }}</code> · {{ $payment->bkash_sender }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-right font-bold text-[#0F2942] tabular-nums">
                                        {{ Money::format($payment->amount) }}
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <x-badge :enum="$payment->status" size="xs" />
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                        {{ $payment->collector?->name ?? '—' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-slate-500">
                                        @if($payment->method === PaymentMethod::Bkash)
                                            @if($payment->verifier)
                                                <span>{{ $payment->verifier->name }} · {{ $payment->verified_at?->format('d M, h:i A') }}</span>
                                            @endif
                                            @if($payment->rejection_reason)
                                                <div class="text-rose-600">{{ $payment->rejection_reason }}</div>
                                            @endif
                                        @else
                                            @if($payment->settlement)
                                                <span class="text-emerald-700 font-medium">Settled {{ $payment->settlement->settled_at->format('d M, h:i A') }}</span>
                                            @else
                                                <span class="text-amber-700 font-medium">Held by rider</span>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($payments->hasPages())
                    <div class="px-5 py-4 border-t border-slate-100">
                        {{ $payments->links() }}
                    </div>
                @endif
            @endif
        </x-card>
    @endif
@endsection
