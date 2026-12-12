<?php

namespace App\Modules\Tracking\Http\Controllers\Admin;

use App\Core\Support\Money;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function index(): View
    {
        return view('admin.tracking.index', [
            'staleAfterMinutes' => (int) config('gasdelivery.tracking.stale_after_minutes'),
        ]);
    }

    /**
     * Lightweight JSON feed polled every 10s by the live map.
     * Reads denormalized users.last_* columns rather than scanning rider_locations.
     */
    public function data(): JsonResponse
    {
        $riders = User::query()
            ->riders()
            ->active()
            ->select([
                'id', 'name', 'phone', 'is_on_duty', 'duty_started_at',
                'last_lat', 'last_lng', 'last_location_at',
            ])
            ->with([
                'activeOrders' => fn ($query) => $query
                    ->select(['id', 'code', 'rider_id', 'customer_id', 'status', 'delivery_area', 'delivery_address'])
                    ->with('customer:id,name,phone')
                    ->orderByRaw('CASE status WHEN ? THEN 0 ELSE 1 END', [OrderStatus::OutForDelivery->value])
                    ->oldest('assigned_at'),
            ])
            ->orderByDesc('is_on_duty')
            ->orderBy('name')
            ->get();

        $activeOrders = Order::query()
            ->active()
            ->whereNotNull('delivery_lat')
            ->whereNotNull('delivery_lng')
            ->select([
                'id', 'code', 'customer_id', 'rider_id', 'status',
                'delivery_address', 'delivery_area', 'delivery_lat', 'delivery_lng', 'total',
            ])
            ->with([
                'customer:id,name,phone',
                'rider:id,name,phone',
            ])
            ->latest('id')
            ->get();

        return response()->json([
            'updated_at' => now()->toIso8601String(),
            'stale_after_minutes' => (int) config('gasdelivery.tracking.stale_after_minutes'),
            'riders' => $riders->map(function (User $rider): array {
                $currentOrder = $rider->activeOrders->first();

                return [
                    'id' => $rider->id,
                    'name' => $rider->name,
                    'phone' => $rider->phone,
                    'is_on_duty' => $rider->is_on_duty,
                    'is_fresh' => $rider->isLocationFresh(),
                    'lat' => $rider->last_lat,
                    'lng' => $rider->last_lng,
                    'last_location_at' => $rider->last_location_at?->toIso8601String(),
                    'last_seen_human' => $rider->last_location_at?->diffForHumans() ?? 'No GPS ping yet',
                    'active_orders_count' => $rider->activeOrders->count(),
                    'current_order' => $currentOrder ? [
                        'code' => $currentOrder->code,
                        'status' => $currentOrder->status->value,
                        'status_label' => $currentOrder->status->label(),
                        'area' => $currentOrder->delivery_area,
                        'customer_name' => $currentOrder->customer?->name,
                        'url' => route('admin.orders.show', $currentOrder),
                    ] : null,
                    'url' => route('admin.riders.show', $rider),
                ];
            })->values(),
            'orders' => $activeOrders->map(fn (Order $order): array => [
                'code' => $order->code,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'status_color' => $order->status->color(),
                'customer_name' => $order->customer?->name,
                'customer_phone' => $order->customer?->phone,
                'address' => $order->delivery_address,
                'area' => $order->delivery_area,
                'lat' => $order->delivery_lat,
                'lng' => $order->delivery_lng,
                'total_formatted' => Money::format($order->total),
                'rider_name' => $order->rider?->name,
                'url' => route('admin.orders.show', $order),
            ])->values(),
        ]);
    }
}
