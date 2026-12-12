@extends('layouts.admin')

@section('title', 'Riders & Cash Settlement')

@php
    use App\Core\Support\Money;
@endphp

@section('content')
    <x-page-header
        title="ডেলিভারি রাইডার ও নগদ হিসাব (Riders &amp; Cash)"
        subtitle="ডিউটি অবস্থা, আজকের ডেলিভারি, হাতে থাকা নগদ এবং ক্যাশ জমা পরিচালনা করুন।"
    >
        <x-slot:actions>
            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-[#0F2942] shadow-xs">
                মোট হাতে নগদ (Cash Held): <span class="text-[#E65100] tabular-nums">{{ Money::format($totalCashHeld) }}</span>
            </span>
            @if(auth()->user()->isAdmin() && auth()->user()->hasPermission('employees.manage'))
                <x-button :href="route('admin.riders.create')" variant="primary" size="sm">
                    + নতুন রাইডার (Add Rider)
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Riders List --}}
    <x-card title="রাইডার তালিকা (Riders)" :padding="false" class="mb-3">
        @if($riders->isEmpty())
            <x-empty-state title="No riders yet" description="Add your delivery riders so they can log in on the Android app.">
                @if(auth()->user()->isAdmin() && auth()->user()->hasPermission('employees.manage'))
                    <x-button :href="route('admin.riders.create')" size="sm">+ Add Rider</x-button>
                @endif
            </x-empty-state>
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5 text-left">রাইডার (Rider)</th>
                            <th class="px-4 py-3.5 text-left">ডিউটি (Duty)</th>
                            <th class="px-4 py-3.5 text-right">চলমান (Active)</th>
                            <th class="px-4 py-3.5 text-right">আজকের ডেলিভারি</th>
                            <th class="px-4 py-3.5 text-right">হাতে নগদ (Cash)</th>
                            <th class="px-5 py-3.5 text-right">কার্যক্রম (Actions)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($riders as $rider)
                            @php
                                $cashInHand = (float) ($rider->cash_in_hand_sum ?? 0);
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('admin.riders.show', $rider) }}" class="font-semibold text-[#0F2942] hover:text-[#E65100]">
                                        {{ $rider->name }}
                                    </a>
                                    <div class="mt-0.5 text-xs">
                                        <x-phone-link :phone="$rider->phone" />
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        @if(! $rider->is_active)
                                            <x-badge color="rose" size="xs">Deactivated</x-badge>
                                        @elseif($rider->is_on_duty)
                                            <x-badge color="emerald" size="xs" :dot="true">On duty</x-badge>
                                        @else
                                            <x-badge color="slate" size="xs">Off duty</x-badge>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-slate-400 mt-1">
                                        {{ $rider->last_location_at ? 'Last ping '.$rider->last_location_at->diffForHumans() : 'No GPS ping' }}
                                    </p>
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums font-medium text-[#0F2942]">
                                    {{ $rider->active_orders_count }}
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums font-medium text-[#0F2942]">
                                    {{ $rider->today_deliveries_count }}
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums font-bold {{ $cashInHand > 0 ? 'text-[#E65100]' : 'text-slate-500' }}">
                                    {{ Money::format($cashInHand) }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-2">
                                        @if($cashInHand > 0 && auth()->user()->hasPermission('riders.settle_cash'))
                                            <x-button
                                                type="button"
                                                variant="primary"
                                                size="xs"
                                                x-data
                                                x-on:click="$dispatch('open-modal', 'settle-rider-{{ $rider->id }}')"
                                            >
                                                Settle cash
                                            </x-button>
                                        @endif
                                        <x-button :href="route('admin.riders.show', $rider)" variant="outline" size="xs">
                                            Details
                                        </x-button>
                                        @if(auth()->user()->isAdmin() && auth()->user()->hasPermission('employees.manage'))
                                            <x-button :href="route('admin.riders.edit', $rider)" variant="ghost" size="xs">
                                                Edit
                                            </x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile cards --}}
            <div class="md:hidden divide-y divide-slate-100">
                @foreach($riders as $rider)
                    @php
                        $cashInHand = (float) ($rider->cash_in_hand_sum ?? 0);
                    @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <a href="{{ route('admin.riders.show', $rider) }}" class="font-bold text-sm text-[#0F2942]">
                                    {{ $rider->name }}
                                </a>
                                <div class="mt-0.5 text-xs"><x-phone-link :phone="$rider->phone" /></div>
                            </div>
                            @if(! $rider->is_active)
                                <x-badge color="rose" size="xs">Deactivated</x-badge>
                            @elseif($rider->is_on_duty)
                                <x-badge color="emerald" size="xs" :dot="true">On duty</x-badge>
                            @else
                                <x-badge color="slate" size="xs">Off duty</x-badge>
                            @endif
                        </div>

                        <div class="grid grid-cols-3 gap-2 text-center bg-slate-50 rounded-xl p-2.5 text-xs">
                            <div>
                                <span class="block text-slate-400">Active</span>
                                <span class="font-bold text-[#0F2942]">{{ $rider->active_orders_count }}</span>
                            </div>
                            <div>
                                <span class="block text-slate-400">Today</span>
                                <span class="font-bold text-[#0F2942]">{{ $rider->today_deliveries_count }}</span>
                            </div>
                            <div>
                                <span class="block text-slate-400">Cash</span>
                                <span class="font-bold text-[#E65100]">{{ Money::format($cashInHand) }}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2">
                            @if($cashInHand > 0 && auth()->user()->hasPermission('riders.settle_cash'))
                                <x-button
                                    type="button"
                                    variant="primary"
                                    size="xs"
                                    x-data
                                    x-on:click="$dispatch('open-modal', 'settle-rider-{{ $rider->id }}')"
                                >
                                    Settle cash
                                </x-button>
                            @endif
                            <x-button :href="route('admin.riders.show', $rider)" variant="outline" size="xs">Details</x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>

    {{-- Settle cash confirm modals --}}
    @foreach($riders as $rider)
        @php $cashInHand = (float) ($rider->cash_in_hand_sum ?? 0); @endphp
        @if($cashInHand > 0)
            <x-modal
                name="settle-rider-{{ $rider->id }}"
                title="Settle Cash — {{ $rider->name }}"
                subtitle="Confirm handover of {{ Money::format($cashInHand) }} from rider to owner."
            >
                <form method="POST" action="{{ route('admin.riders.settle', $rider) }}" class="space-y-4">
                    @csrf
                    <div class="rounded-xl bg-orange-50 border border-orange-200 px-4 py-3 text-sm text-[#0F2942]">
                        Amount to settle: <strong class="text-[#E65100] tabular-nums">{{ Money::format($cashInHand) }}</strong>
                    </div>

                    <x-input
                        name="notes"
                        label="Handover Notes (Optional)"
                        placeholder="e.g. Evening cash handover"
                    />

                    <div class="flex justify-end gap-2">
                        <x-button type="button" variant="outline" x-on:click="$dispatch('close-modal', 'settle-rider-{{ $rider->id }}')">Cancel</x-button>
                        <x-button type="submit" variant="primary">Confirm Settlement</x-button>
                    </div>
                </form>
            </x-modal>
        @endif
    @endforeach

    {{-- Settlement History --}}
    <x-card title="ক্যাশ জমার ইতিহাস (Cash Settlement History)" subtitle="রাইডারদের কাছ থেকে জমা নেওয়া নগদ টাকার রেকর্ড" :padding="false">
        @if($settlements->isEmpty())
            <x-empty-state title="No cash settlements yet" description="When a rider hands over collected cash, the settlement record will appear here." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left">Settled At</th>
                            <th class="px-4 py-3 text-left">Rider</th>
                            <th class="px-4 py-3 text-right">Payments</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3 text-left">Received By</th>
                            <th class="px-5 py-3 text-left">Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($settlements as $settlement)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 whitespace-nowrap text-xs text-slate-600">
                                    {{ $settlement->settled_at->format('d M Y, h:i A') }}
                                </td>
                                <td class="px-4 py-3 font-medium text-[#0F2942]">
                                    <a href="{{ route('admin.riders.show', $settlement->rider) }}" class="hover:text-[#E65100]">
                                        {{ $settlement->rider->name }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-slate-600">
                                    {{ $settlement->payments_count }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums font-bold text-emerald-700">
                                    {{ Money::format($settlement->amount) }}
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    {{ $settlement->settler?->name ?? '—' }}
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-500">
                                    {{ $settlement->notes ?? '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($settlements->hasPages())
                <div class="px-5 py-4 border-t border-slate-100">
                    {{ $settlements->links() }}
                </div>
            @endif
        @endif
    </x-card>
@endsection
