@extends('layouts.admin')

@section('title', $rider->name)

@php
    use App\Core\Support\Money;
@endphp

@section('content')
    <x-page-header
        :title="$rider->name"
        :subtitle="'Phone: ' . $rider->phone . ' · ' . ($rider->is_active ? ($rider->is_on_duty ? 'Currently on duty' : 'Off duty') : 'Account deactivated')"
        :back-url="route('admin.riders.index')"
        back-label="All riders"
    >
        <x-slot:actions>
            @if($summary['cash_in_hand'] > 0 && auth()->user()->hasPermission('riders.settle_cash'))
                <x-button
                    type="button"
                    variant="primary"
                    size="sm"
                    x-data
                    x-on:click="$dispatch('open-modal', 'settle-cash-modal')"
                >
                    Settle Cash ({{ Money::format($summary['cash_in_hand']) }})
                </x-button>
            @endif
            @if(auth()->user()->isAdmin() && auth()->user()->hasPermission('employees.manage'))
                <x-button :href="route('admin.riders.edit', $rider)" variant="outline" size="sm">Edit Profile</x-button>
                <x-button
                    type="button"
                    variant="outline"
                    size="sm"
                    x-data
                    x-on:click="$dispatch('open-modal', 'reset-password-modal')"
                >
                    Reset Password
                </x-button>
                @if($rider->is_active)
                    <x-button
                        type="button"
                        variant="danger"
                        size="sm"
                        x-data
                        x-on:click="$dispatch('open-modal', 'deactivate-rider-modal')"
                    >
                        Deactivate
                    </x-button>
                @else
                    <form method="POST" action="{{ route('admin.riders.toggle', $rider) }}">
                        @csrf
                        @method('PATCH')
                        <x-button type="submit" variant="success" size="sm">Reactivate</x-button>
                    </form>
                @endif
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Today's summary stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-2.5 mb-3">
        <x-stat-card label="Today's Deliveries" :value="number_format($summary['deliveries'])" tone="navy" />
        <x-stat-card label="Active Orders" :value="number_format($summary['active_orders'])" tone="sky" />
        <x-stat-card label="Cash Collected Today" :value="Money::format($summary['cash_collected'])" tone="emerald" />
        <x-stat-card label="bKash Collected Today" :value="Money::format($summary['bkash_collected'])" tone="amber" />
        <x-stat-card label="Cash in Hand" :value="Money::format($summary['cash_in_hand'])" :tone="$summary['cash_in_hand'] > 0 ? 'orange' : 'emerald'" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
        <div class="lg:col-span-6 space-y-3">
            <x-card title="Active Orders ({{ $activeOrders->count() }})" :padding="false">
                @if($activeOrders->isEmpty())
                    <x-empty-state title="No active orders" description="This rider currently has no pending deliveries." />
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($activeOrders as $order)
                            <div class="p-4 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-sm text-[#E65100] hover:underline">
                                        {{ $order->code }}
                                    </a>
                                    <p class="text-xs text-[#0F2942] font-medium truncate">
                                        {{ $order->customer->name }} · {{ $order->delivery_area ?? 'Dhaka' }}
                                    </p>
                                    <div class="text-xs"><x-phone-link :phone="$order->customer->phone" /></div>
                                </div>
                                <div class="text-right shrink-0 space-y-1">
                                    <x-badge :enum="$order->status" size="xs" />
                                    <div class="text-xs font-bold text-[#0F2942] tabular-nums">{{ Money::format($order->total) }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card title="Recent Delivered Orders" :padding="false">
                @if($recentDelivered->isEmpty())
                    <x-empty-state title="No deliveries yet" description="Completed deliveries will appear here." />
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($recentDelivered as $order)
                            <div class="p-4 flex items-center justify-between gap-3">
                                <div>
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-sm text-[#E65100] hover:underline">
                                        {{ $order->code }}
                                    </a>
                                    <p class="text-xs text-slate-500">
                                        {{ $order->customer->name }} · {{ $order->delivered_at?->format('d M, h:i A') }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-bold text-[#0F2942] tabular-nums">{{ Money::format($order->total) }}</div>
                                    <x-badge :enum="$order->payment_status" size="xs" />
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        <div class="lg:col-span-6">
            <x-card title="Cash Settlement History" :padding="false">
                @if($settlements->isEmpty())
                    <x-empty-state title="No settlements recorded" description="Cash handovers for this rider will appear here." />
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($settlements as $settlement)
                            <div class="p-4 flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-bold text-sm text-emerald-700 tabular-nums">{{ Money::format($settlement->amount) }}</p>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        {{ $settlement->payments_count }} payments · Settled {{ $settlement->settled_at->format('d M Y, h:i A') }}
                                    </p>
                                    @if($settlement->notes)
                                        <p class="text-xs text-slate-600 mt-1">{{ $settlement->notes }}</p>
                                    @endif
                                </div>
                                <span class="text-xs text-slate-500 shrink-0">
                                    by {{ $settlement->settler?->name ?? '—' }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    @if($settlements->hasPages())
                        <div class="px-5 py-4 border-t border-slate-100">
                            {{ $settlements->links() }}
                        </div>
                    @endif
                @endif
            </x-card>
        </div>
    </div>

    {{-- Modals --}}
    @if($summary['cash_in_hand'] > 0)
        <x-modal
            name="settle-cash-modal"
            title="Settle Cash — {{ $rider->name }}"
            subtitle="All unsettled cash payments will be attached to one settlement record."
        >
            <form method="POST" action="{{ route('admin.riders.settle', $rider) }}" class="space-y-4">
                @csrf
                <div class="rounded-xl bg-orange-50 border border-orange-200 px-4 py-3 text-sm">
                    Cash in hand: <strong class="text-[#E65100] tabular-nums">{{ Money::format($summary['cash_in_hand']) }}</strong>
                </div>
                <x-input name="notes" label="Notes (Optional)" placeholder="e.g. Handed over at Dhanmondi office" />
                <div class="flex justify-end gap-2">
                    <x-button type="button" variant="outline" x-on:click="$dispatch('close-modal', 'settle-cash-modal')">Cancel</x-button>
                    <x-button type="submit" variant="primary">Confirm Settlement</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    <x-modal name="reset-password-modal" title="Reset Password — {{ $rider->name }}" subtitle="This will also sign out existing rider app sessions.">
        <form method="POST" action="{{ route('admin.riders.password', $rider) }}" class="space-y-4">
            @csrf
            @method('PATCH')
            <x-input
                name="password"
                label="New Password"
                type="password"
                hint="Min 8 chars, mixed case, and at least one number."
                required
            />
            <x-input name="password_confirmation" label="Confirm New Password" type="password" required />
            <div class="flex justify-end gap-2">
                <x-button type="button" variant="outline" x-on:click="$dispatch('close-modal', 'reset-password-modal')">Cancel</x-button>
                <x-button type="submit" variant="primary">Reset Password</x-button>
            </div>
        </form>
    </x-modal>

    @if($rider->is_active)
        <x-modal name="deactivate-rider-modal" title="Deactivate {{ $rider->name }}?" subtitle="This immediately blocks login and revokes all active rider app tokens.">
            <form method="POST" action="{{ route('admin.riders.toggle', $rider) }}" class="space-y-4">
                @csrf
                @method('PATCH')
                <p class="text-sm text-slate-600">
                    Are you sure you want to deactivate <strong>{{ $rider->name }}</strong>? Existing assigned orders will remain visible in Orders so you can reassign them.
                </p>
                <div class="flex justify-end gap-2">
                    <x-button type="button" variant="outline" x-on:click="$dispatch('close-modal', 'deactivate-rider-modal')">Cancel</x-button>
                    <x-button type="submit" variant="danger">Deactivate Rider</x-button>
                </div>
            </form>
        </x-modal>
    @endif
@endsection
