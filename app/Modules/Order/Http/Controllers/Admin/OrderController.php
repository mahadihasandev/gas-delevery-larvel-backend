<?php

namespace App\Modules\Order\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Catalog\Actions\GetActiveProductsAction;
use App\Modules\Order\Actions\AssignRiderAction;
use App\Modules\Order\Actions\CancelOrderAction;
use App\Modules\Order\Actions\CreateOrderAction;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Http\Requests\Admin\AssignRiderRequest;
use App\Modules\Order\Http\Requests\Admin\CancelOrderRequest;
use App\Modules\Order\Http\Requests\Admin\StoreOrderRequest;
use App\Modules\Order\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $riderId = $request->query('rider_id');
        $date = $request->query('date');
        $search = trim((string) $request->query('search', ''));

        $query = Order::query()
            ->with([
                'customer:id,name,phone,area',
                'rider:id,name,phone',
                'items:id,order_id,product_name,quantity',
            ]);

        if (filled($status) && OrderStatus::tryFrom((string) $status) !== null) {
            $query->status((string) $status);
        }

        if (filled($riderId)) {
            $query->where('rider_id', (int) $riderId);
        }

        if (filled($date)) {
            try {
                $day = Carbon::createFromFormat('Y-m-d', (string) $date);
                $query->whereBetween('created_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()]);
            } catch (\Throwable) {
                // Ignore malformed date query string
            }
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search): void {
                        $cq->where('phone', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $query->latest('id')->paginate(15)->withQueryString();
        $riders = User::query()->riders()->orderBy('name')->get(['id', 'name', 'is_active']);

        return view('admin.orders.index', [
            'orders' => $orders,
            'riders' => $riders,
            'statuses' => OrderStatus::cases(),
            'filters' => [
                'status' => $status,
                'rider_id' => $riderId,
                'date' => $date,
                'search' => $search,
            ],
        ]);
    }

    public function create(Request $request, GetActiveProductsAction $getProducts): View
    {
        $products = $getProducts->execute();
        $riders = User::query()
            ->riders()
            ->active()
            ->withCount('activeOrders')
            ->orderByDesc('is_on_duty')
            ->orderBy('name')
            ->get(['id', 'name', 'is_on_duty']);

        $productData = $products->map(fn ($product) => [
            'id' => $product->id,
            'name' => ($product->brand ? $product->brand->name.' ' : '').$product->name,
            'type' => $product->type->value,
            'type_label' => $product->type->label(),
            'price' => (float) $product->current_price,
            'is_stale' => $product->isPriceStale(),
        ])->values();

        return view('admin.orders.create', [
            'products' => $products,
            'productData' => $productData,
            'riders' => $riders,
            'prefillPhone' => (string) $request->query('phone', ''),
            'hasStalePrices' => $products->contains(fn ($p) => $p->isPriceStale()),
        ]);
    }

    public function store(StoreOrderRequest $request, CreateOrderAction $action): RedirectResponse
    {
        $order = $action->execute($request->validated(), $request->user());

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', "Order {$order->code} created.");
    }

    public function show(Order $order): View
    {
        $order->load([
            'customer.user',
            'rider',
            'creator:id,name',
            'items.product.brand',
            'payments.collector:id,name',
            'payments.verifier:id,name',
        ]);

        $riders = User::query()
            ->riders()
            ->active()
            ->withCount('activeOrders')
            ->orderByDesc('is_on_duty')
            ->orderBy('name')
            ->get(['id', 'name', 'is_on_duty']);

        return view('admin.orders.show', [
            'order' => $order,
            'riders' => $riders,
        ]);
    }

    public function assign(AssignRiderRequest $request, Order $order, AssignRiderAction $action): RedirectResponse
    {
        $rider = User::query()->riders()->active()->findOrFail($request->validated('rider_id'));
        $action->execute($order, $rider);

        return back()->with('success', "Order {$order->code} assigned to {$rider->name}.");
    }

    public function cancel(CancelOrderRequest $request, Order $order, CancelOrderAction $action): RedirectResponse
    {
        $action->execute($order, $request->validated('reason'));

        return back()->with('success', "Order {$order->code} has been cancelled.");
    }
}
