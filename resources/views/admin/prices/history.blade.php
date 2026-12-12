@extends('layouts.admin')

@section('title', 'Price History — '.$product->name)

@php
    use App\Core\Support\Money;
@endphp

@section('content')
    <x-page-header
        :title="($product->brand ? $product->brand->name.' ' : '').$product->name"
        :subtitle="'Full daily price log · Current price: ' . Money::format($product->current_price)"
        :back-url="route('admin.prices.index')"
        back-label="Today's prices"
    />

    <x-card :padding="false">
        @if($history->isEmpty())
            <x-empty-state title="No price changes recorded" description="Once you confirm prices for this product, every rate change will appear here." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left">Effective Date</th>
                            <th class="px-4 py-3 text-right">Previous Price</th>
                            <th class="px-4 py-3 text-right">Price</th>
                            <th class="px-4 py-3 text-right">Change</th>
                            <th class="px-4 py-3 text-left">Set By</th>
                            <th class="px-5 py-3 text-right">Logged At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($history as $row)
                            @php
                                $diff = $row->previous_price !== null ? (float) $row->price - (float) $row->previous_price : null;
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 font-medium text-[#0F2942]">{{ $row->effective_date->format('d M Y') }}</td>
                                <td class="px-4 py-3 text-right text-slate-500 tabular-nums">
                                    {{ $row->previous_price !== null ? Money::format($row->previous_price) : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-[#0F2942] tabular-nums">{{ Money::format($row->price) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-xs font-semibold">
                                    @if($diff === null || abs($diff) < 0.01)
                                        <span class="text-slate-400">Confirmed</span>
                                    @elseif($diff > 0)
                                        <span class="text-rose-600">+{{ Money::format($diff) }}</span>
                                    @else
                                        <span class="text-emerald-600">-{{ Money::format(abs($diff)) }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $row->setter?->name ?? 'System' }}</td>
                                <td class="px-5 py-3 text-right text-xs text-slate-400">{{ $row->created_at?->format('d M Y, h:i A') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($history->hasPages())
                <div class="px-5 py-4 border-t border-slate-100">
                    {{ $history->links() }}
                </div>
            @endif
        @endif
    </x-card>
@endsection
