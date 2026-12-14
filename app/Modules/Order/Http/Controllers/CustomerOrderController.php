<?php

namespace App\Modules\Order\Http\Controllers;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Http\Concerns\ApiResponses;
use App\Modules\Order\Actions\CancelOrderAction;
use App\Modules\Order\Actions\CreateCustomerOrderAction;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Http\Requests\StoreCustomerOrderRequest;
use App\Modules\Order\Http\Resources\OrderResource;
use App\Modules\Order\Models\Order;
use App\Modules\Tracking\Models\RiderLocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Customer-facing order & live delivery tracking endpoints.
 * Strictly scoped to the authenticated customer's profile.
 */
class CustomerOrderController extends Controller
{
    use ApiResponses;

    private const RELATIONS = ['customer', 'rider', 'items', 'latestPayment'];

    /** GET /v1/customer/orders?status=active|completed */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', 'in:active,completed,all']]);

        $customer = $request->user()->customerProfile()->first();
        if ($customer === null) {
            return $this->success([]);
        }

        $query = $customer->orders()->with(self::RELATIONS);
        $filter = $request->input('status', 'all');

        if ($filter === 'active') {
            $query->active();
        } elseif ($filter === 'completed') {
            $query->whereIn('status', [OrderStatus::Delivered->value, OrderStatus::Cancelled->value]);
        }

        $orders = $query->latest('id')->limit(50)->get();

        return $this->success(OrderResource::collection($orders));
    }

    /** POST /v1/customer/orders */
    public function store(StoreCustomerOrderRequest $request, CreateCustomerOrderAction $action): JsonResponse
    {
        $order = $action->execute($request->user(), $request->validated());

        return $this->created(OrderResource::make($order), 'Order placed! We will assign a delivery man shortly.');
    }

    /** GET /v1/customer/orders/{code} */
    public function show(Request $request, string $code): JsonResponse
    {
        return $this->success(OrderResource::make($this->findOwnOrder($request, $code)));
    }

    /**
     * GET /v1/customer/orders/{code}/tracking
     * Exposes rider GPS + live Google Fit-style breadcrumb trail while assigned or out for delivery.
     */
    public function tracking(Request $request, string $code): JsonResponse
    {
        $order = $this->findOwnOrder($request, $code);
        $trackable = in_array($order->status, [OrderStatus::Assigned, OrderStatus::OutForDelivery], true);
        $rider = $trackable ? $order->rider : null;

        $trail = [];
        if ($rider !== null) {
            $since = ($order->out_for_delivery_at ?? $order->assigned_at ?? now()->subHours(2))->copy()->subMinutes(15);
            $trail = RiderLocation::query()
                ->where('rider_id', $rider->id)
                ->where('recorded_at', '>=', $since)
                ->orderBy('recorded_at')
                ->orderBy('id')
                ->limit(200)
                ->get(['lat', 'lng', 'recorded_at'])
                ->map(fn (RiderLocation $pt): array => [
                    'lat' => (float) $pt->lat,
                    'lng' => (float) $pt->lng,
                    'recorded_at' => $pt->recorded_at?->toIso8601String(),
                ])
                ->values()
                ->all();

            if ($rider->last_lat !== null && $rider->last_lng !== null) {
                $last = end($trail);
                if (! $last || abs($last['lat'] - (float) $rider->last_lat) > 1e-6 || abs($last['lng'] - (float) $rider->last_lng) > 1e-6) {
                    $trail[] = [
                        'lat' => (float) $rider->last_lat,
                        'lng' => (float) $rider->last_lng,
                        'recorded_at' => $rider->last_location_at?->toIso8601String(),
                    ];
                }
            }
        }

        return $this->success([
            'order_code' => $order->code,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'tracking_active' => $trackable && $rider !== null,
            'rider' => $rider !== null ? [
                'name' => $rider->name,
                'phone' => $rider->phone,
                'is_on_duty' => $rider->is_on_duty,
                'lat' => $rider->last_lat,
                'lng' => $rider->last_lng,
                'last_location_at' => $rider->last_location_at?->toIso8601String(),
                'is_fresh' => $rider->isLocationFresh(),
            ] : null,
            'destination' => [
                'address' => $order->delivery_address,
                'area' => $order->delivery_area,
                'landmark' => $order->delivery_landmark,
                'lat' => $order->delivery_lat,
                'lng' => $order->delivery_lng,
            ],
            'trail' => $trail,
        ]);
    }

    /** POST /v1/customer/orders/{code}/cancel */
    public function cancel(Request $request, string $code, CancelOrderAction $action): JsonResponse
    {
        $order = $this->findOwnOrder($request, $code);

        if ($order->status !== OrderStatus::Pending) {
            throw BusinessRuleException::because(
                'Orders can only be cancelled before a delivery man is assigned. Please call support for help.'
            );
        }

        $reason = trim((string) $request->input('reason', 'Cancelled by customer'));
        $cancelled = $action->execute($order, $reason !== '' ? $reason : 'Cancelled by customer');

        return $this->success(OrderResource::make($cancelled->load(self::RELATIONS)), 'Order cancelled.');
    }

    private function findOwnOrder(Request $request, string $code): Order
    {
        $customer = $request->user()->customerProfile()->firstOrFail();

        return $customer->orders()
            ->with(self::RELATIONS)
            ->where('code', $code)
            ->firstOrFail();
    }
}
