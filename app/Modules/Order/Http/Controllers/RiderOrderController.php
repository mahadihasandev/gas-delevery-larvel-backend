<?php

namespace App\Modules\Order\Http\Controllers;

use App\Core\Http\Concerns\ApiResponses;
use App\Modules\Order\Actions\DeliverOrderAction;
use App\Modules\Order\Actions\RejectAssignmentAction;
use App\Modules\Order\Actions\StartDeliveryAction;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Http\Requests\DeliverOrderRequest;
use App\Modules\Order\Http\Resources\OrderResource;
use App\Modules\Order\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;

/**
 * Rider-facing order endpoints. Every lookup is scoped to the signed-in rider,
 * so a rider can never read or change another rider's order (it simply 404s).
 */
class RiderOrderController extends Controller
{
    use ApiResponses;

    private const RELATIONS = ['customer', 'items', 'latestPayment'];

    /** GET /rider/orders?status=active|completed&date=YYYY-MM-DD */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', 'in:active,completed'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $query = $request->user()->riderOrders()->with(self::RELATIONS);

        if ($request->input('status', 'active') === 'active') {
            $orders = $query->active()
                ->orderByRaw("CASE status WHEN ? THEN 0 ELSE 1 END", [OrderStatus::OutForDelivery->value])
                ->oldest('assigned_at')
                ->get();

            return $this->success(OrderResource::collection($orders));
        }

        $query->whereIn('status', [OrderStatus::Delivered->value, OrderStatus::Cancelled->value]);

        if ($request->filled('date')) {
            $day = Carbon::parse($request->input('date'));
            $query->whereBetween('updated_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()]);
        }

        return $this->paginated(
            $query->latest('updated_at')->paginate(20)->withQueryString(),
            OrderResource::class
        );
    }

    /** GET /rider/orders/{code} */
    public function show(Request $request, string $code): JsonResponse
    {
        return $this->success(OrderResource::make($this->findOwnOrder($request, $code)));
    }

    /** POST /rider/orders/{code}/start */
    public function start(Request $request, string $code, StartDeliveryAction $action): JsonResponse
    {
        $order = $action->execute($this->findOwnOrder($request, $code));

        return $this->success(OrderResource::make($order->load(self::RELATIONS)), 'Delivery started. Drive safe!');
    }

    /** POST /rider/orders/{code}/reject */
    public function reject(Request $request, string $code, RejectAssignmentAction $action): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $order = $action->execute(
            $this->findOwnOrder($request, $code),
            $request->user(),
            $validated['reason'] ?? null
        );

        return $this->success(
            OrderResource::make($order),
            'Order rejected and returned to dispatch.'
        );
    }

    /** POST /rider/orders/{code}/deliver */
    public function deliver(DeliverOrderRequest $request, string $code, DeliverOrderAction $action): JsonResponse
    {
        $order = $action->execute($this->findOwnOrder($request, $code), $request->user(), $request->validated());

        return $this->success(OrderResource::make($order), 'Order delivered.');
    }

    private function findOwnOrder(Request $request, string $code): Order
    {
        return $request->user()->riderOrders()
            ->with(self::RELATIONS)
            ->where('code', $code)
            ->firstOrFail();
    }
}
