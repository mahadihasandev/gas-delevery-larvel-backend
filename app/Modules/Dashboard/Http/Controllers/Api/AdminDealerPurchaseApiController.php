<?php

namespace App\Modules\Dashboard\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DealerPurchase;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderItem;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Dealer van cylinder/stock purchases & Buy-vs-Sell Profit/Loss ledger for Admin mobile app.
 */
class AdminDealerPurchaseApiController extends Controller
{
    public function index(): JsonResponse
    {
        $now = now();
        $todayStart = $now->copy()->startOfDay();
        $monthStart = $now->copy()->startOfMonth();

        // Precompute all-time weighted landed cost per product so even when a dealer van came
        // yesterday and cylinders sell today, today's profit/loss is still calculated accurately.
        $allTimeCostByKey = $this->computeAllTimeLandedUnitCosts();

        $recentPurchases = DealerPurchase::query()
            ->with('product:id,current_price')
            ->orderByDesc('purchased_at')
            ->orderByDesc('id')
            ->limit(60)
            ->get()
            ->map(fn (DealerPurchase $p): array => $this->serializePurchase($p))
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'generated_at' => $now->toIso8601String(),
                'today_label' => $now->format('d M Y'),
                'month_label' => $now->format('F Y'),
                'today' => $this->buildPeriodReport($todayStart, $allTimeCostByKey),
                'this_month' => $this->buildPeriodReport($monthStart, $allTimeCostByKey),
                'all_time' => $this->buildPeriodReport(null, $allTimeCostByKey),
                'recent_purchases' => $recentPurchases,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:5000'],
            'unit_buy_price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'van_fare' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'empty_returned' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'dealer_name' => ['nullable', 'string', 'max:140'],
            'van_number' => ['nullable', 'string', 'max:60'],
            'invoice_no' => ['nullable', 'string', 'max:60'],
            'payment_method' => ['nullable', Rule::in(['cash', 'bkash', 'bank', 'due'])],
            'paid_amount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'purchased_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var Product $product */
        $product = Product::query()->findOrFail($data['product_id']);
        $qty = (int) $data['quantity'];
        $unitBuyPrice = round((float) $data['unit_buy_price'], 2);
        $vanFare = round((float) ($data['van_fare'] ?? 0), 2);
        $totalCost = round(($qty * $unitBuyPrice) + $vanFare, 2);
        $paymentMethod = $data['payment_method'] ?? 'cash';

        if ($paymentMethod === 'due') {
            $paidAmount = round(min($totalCost, (float) ($data['paid_amount'] ?? 0)), 2);
        } elseif (array_key_exists('paid_amount', $data) && $data['paid_amount'] !== null) {
            $paidAmount = round(min($totalCost, (float) $data['paid_amount']), 2);
        } else {
            $paidAmount = $totalCost;
        }
        $dueAmount = round(max(0, $totalCost - $paidAmount), 2);

        $purchase = DealerPurchase::query()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_type' => $product->type->value,
            'dealer_name' => isset($data['dealer_name']) && trim((string) $data['dealer_name']) !== ''
                ? trim((string) $data['dealer_name'])
                : null,
            'van_number' => isset($data['van_number']) && trim((string) $data['van_number']) !== ''
                ? trim((string) $data['van_number'])
                : null,
            'invoice_no' => isset($data['invoice_no']) && trim((string) $data['invoice_no']) !== ''
                ? trim((string) $data['invoice_no'])
                : null,
            'quantity' => $qty,
            'empty_returned' => (int) ($data['empty_returned'] ?? 0),
            'unit_buy_price' => $unitBuyPrice,
            'van_fare' => $vanFare,
            'total_cost' => $totalCost,
            'payment_method' => $paymentMethod,
            'paid_amount' => $paidAmount,
            'due_amount' => $dueAmount,
            'purchased_at' => $data['purchased_at'] ?? now()->toDateString(),
            'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? trim((string) $data['notes'])
                : null,
            'created_by' => $request->user()?->id,
        ]);

        $purchase->load('product:id,current_price');

        return response()->json([
            'success' => true,
            'message' => 'ডিলার ভ্যান ক্রয় রেকর্ড সেভ হয়েছে।',
            'data' => $this->serializePurchase($purchase),
        ], 201);
    }

    public function payDue(Request $request, DealerPurchase $purchase): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['nullable', 'numeric', 'min:0.01', 'max:99999999'],
            'payment_method' => ['nullable', Rule::in(['cash', 'bkash', 'bank'])],
        ]);

        $remainingDue = round((float) $purchase->due_amount, 2);
        if ($remainingDue <= 0) {
            return response()->json([
                'success' => true,
                'message' => 'এই বিলের কোনো বাকি নেই।',
                'data' => $this->serializePurchase($purchase),
            ]);
        }

        $payNow = isset($data['amount'])
            ? round(min($remainingDue, (float) $data['amount']), 2)
            : $remainingDue;

        $newPaid = round((float) $purchase->paid_amount + $payNow, 2);
        $newDue = round(max(0, (float) $purchase->total_cost - $newPaid), 2);

        $purchase->update([
            'paid_amount' => $newPaid,
            'due_amount' => $newDue,
            'payment_method' => $newDue <= 0
                ? ($data['payment_method'] ?? ($purchase->payment_method === 'due' ? 'cash' : $purchase->payment_method))
                : $purchase->payment_method,
        ]);

        $purchase->refresh()->load('product:id,current_price');

        return response()->json([
            'success' => true,
            'message' => $newDue <= 0
                ? 'ডিলারের সম্পূর্ণ বাকি পরিশোধ হয়েছে।'
                : 'আংশিক বাকি পরিশোধ হয়েছে।',
            'data' => $this->serializePurchase($purchase),
        ]);
    }

    public function destroy(DealerPurchase $purchase): JsonResponse
    {
        $purchase->delete();

        return response()->json([
            'success' => true,
            'message' => 'ডিলার ক্রয় রেকর্ড মুছে ফেলা হয়েছে।',
        ]);
    }

    /**
     * Weighted average landed buy cost (including van fare) per product across all recorded purchases.
     *
     * @return array<string, float>
     */
    private function computeAllTimeLandedUnitCosts(): array
    {
        $rows = DealerPurchase::query()
            ->select([
                'product_id',
                'product_name',
                DB::raw('SUM(quantity) as total_qty'),
                DB::raw('SUM(total_cost) as total_cost'),
            ])
            ->groupBy('product_id', 'product_name')
            ->get();

        $map = [];
        foreach ($rows as $r) {
            $qty = (int) $r->total_qty;
            if ($qty <= 0) {
                continue;
            }
            $key = $this->productKey($r->product_id ? (int) $r->product_id : null, (string) $r->product_name);
            $map[$key] = round((float) $r->total_cost / $qty, 2);
        }

        return $map;
    }

    /**
     * @param  array<string, float>  $allTimeCostByKey
     * @return array<string, mixed>
     */
    private function buildPeriodReport(?CarbonInterface $from, array $allTimeCostByKey): array
    {
        // 1. Aggregate dealer purchases in period
        $purchaseBase = DealerPurchase::query()
            ->when($from !== null, fn ($q) => $q->whereDate('purchased_at', '>=', $from->toDateString()));

        $purchaseAgg = (clone $purchaseBase)
            ->selectRaw('COUNT(*) as trips_count')
            ->selectRaw('COALESCE(SUM(quantity), 0) as bought_qty')
            ->selectRaw('COALESCE(SUM(empty_returned), 0) as empty_returned_qty')
            ->selectRaw('COALESCE(SUM(quantity * unit_buy_price), 0) as bought_subtotal')
            ->selectRaw('COALESCE(SUM(van_fare), 0) as van_fare_total')
            ->selectRaw('COALESCE(SUM(total_cost), 0) as total_bought_cost')
            ->selectRaw('COALESCE(SUM(paid_amount), 0) as total_paid')
            ->selectRaw('COALESCE(SUM(due_amount), 0) as total_due')
            ->first();

        $boughtByProduct = (clone $purchaseBase)
            ->select([
                'product_id',
                'product_name',
                'product_type',
                DB::raw('SUM(quantity) as bought_qty'),
                DB::raw('SUM(empty_returned) as empty_returned'),
                DB::raw('SUM(total_cost) as total_bought_cost'),
            ])
            ->groupBy('product_id', 'product_name', 'product_type')
            ->get();

        // 2. Aggregate non-cancelled sales in period
        $soldByProduct = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->when($from !== null, fn ($q) => $q->where('orders.created_at', '>=', $from))
            ->select([
                'order_items.product_id',
                'order_items.product_name',
                DB::raw("COALESCE(products.type, 'refill') as product_type"),
                DB::raw('SUM(order_items.quantity) as sold_qty'),
                DB::raw('SUM(order_items.line_total) as total_sold_revenue'),
            ])
            ->groupBy('order_items.product_id', 'order_items.product_name', 'products.type')
            ->get();

        $soldOrdersCount = Order::query()
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->when($from !== null, fn ($q) => $q->where('created_at', '>=', $from))
            ->count();

        // 3. Merge bought + sold per product
        $merged = [];

        foreach ($boughtByProduct as $row) {
            $pid = $row->product_id ? (int) $row->product_id : null;
            $key = $this->productKey($pid, (string) $row->product_name);
            $typeVal = (string) ($row->product_type ?? 'refill');
            $typeEnum = ProductType::tryFrom($typeVal);

            $merged[$key] = [
                'product_id' => $pid,
                'product_name' => (string) $row->product_name,
                'product_type' => $typeVal,
                'type_label' => $typeEnum?->label() ?? ucfirst($typeVal),
                'bought_qty' => (int) $row->bought_qty,
                'empty_returned' => (int) $row->empty_returned,
                'total_bought_cost' => round((float) $row->total_bought_cost, 2),
                'sold_qty' => 0,
                'total_sold_revenue' => 0.0,
            ];
        }

        foreach ($soldByProduct as $row) {
            $pid = $row->product_id ? (int) $row->product_id : null;
            $key = $this->productKey($pid, (string) $row->product_name);
            $rawType = $row->product_type ?? 'refill';
            $typeVal = $rawType instanceof ProductType ? $rawType->value : (string) $rawType;
            $typeEnum = $rawType instanceof ProductType ? $rawType : ProductType::tryFrom($typeVal);

            if (! isset($merged[$key])) {
                $merged[$key] = [
                    'product_id' => $pid,
                    'product_name' => (string) $row->product_name,
                    'product_type' => $typeVal,
                    'type_label' => $typeEnum?->label() ?? ucfirst($typeVal),
                    'bought_qty' => 0,
                    'empty_returned' => 0,
                    'total_bought_cost' => 0.0,
                    'sold_qty' => 0,
                    'total_sold_revenue' => 0.0,
                ];
            }

            $merged[$key]['sold_qty'] += (int) $row->sold_qty;
            $merged[$key]['total_sold_revenue'] = round(
                $merged[$key]['total_sold_revenue'] + (float) $row->total_sold_revenue,
                2
            );
        }

        $totalSoldQty = 0;
        $totalSoldRevenue = 0.0;
        $estimatedSoldCost = 0.0;
        $costedSoldRevenue = 0.0;
        $productRows = [];

        foreach ($merged as $key => $item) {
            $boughtQty = $item['bought_qty'];
            $boughtCost = $item['total_bought_cost'];
            $soldQty = $item['sold_qty'];
            $soldRev = $item['total_sold_revenue'];

            $periodAvgBuy = $boughtQty > 0 ? round($boughtCost / $boughtQty, 2) : null;
            $effectiveAvgBuy = $periodAvgBuy ?? ($allTimeCostByKey[$key] ?? null);
            $hasBuyCost = $effectiveAvgBuy !== null;

            $avgSellPrice = $soldQty > 0 ? round($soldRev / $soldQty, 2) : 0.0;
            $soldCostBasis = ($hasBuyCost && $soldQty > 0)
                ? round($soldQty * $effectiveAvgBuy, 2)
                : 0.0;
            $profitLoss = ($hasBuyCost && $soldQty > 0)
                ? round($soldRev - $soldCostBasis, 2)
                : 0.0;

            $totalSoldQty += $soldQty;
            $totalSoldRevenue = round($totalSoldRevenue + $soldRev, 2);

            if ($hasBuyCost && $soldQty > 0) {
                $estimatedSoldCost = round($estimatedSoldCost + $soldCostBasis, 2);
                $costedSoldRevenue = round($costedSoldRevenue + $soldRev, 2);
            }

            $productRows[] = [
                'product_id' => $item['product_id'],
                'product_name' => $item['product_name'],
                'product_type' => $item['product_type'],
                'type_label' => $item['type_label'],
                'bought_qty' => $boughtQty,
                'empty_returned' => $item['empty_returned'],
                'avg_buy_cost' => $effectiveAvgBuy ?? 0.0,
                'has_buy_cost' => $hasBuyCost,
                'total_bought_cost' => $boughtCost,
                'sold_qty' => $soldQty,
                'avg_sell_price' => $avgSellPrice,
                'total_sold_revenue' => $soldRev,
                'qty_diff' => $boughtQty - $soldQty,
                'sold_cost_basis' => $soldCostBasis,
                'profit_loss' => $profitLoss,
                'cash_diff' => round($soldRev - $boughtCost, 2),
            ];
        }

        usort($productRows, static function (array $a, array $b): int {
            $activityA = max($a['total_sold_revenue'], $a['total_bought_cost']);
            $activityB = max($b['total_sold_revenue'], $b['total_bought_cost']);

            return $activityB <=> $activityA;
        });

        $boughtQtyTotal = (int) ($purchaseAgg->bought_qty ?? 0);
        $totalBoughtCost = round((float) ($purchaseAgg->total_bought_cost ?? 0), 2);
        $grossProfit = round($costedSoldRevenue - $estimatedSoldCost, 2);
        $cashFlowDiff = round($totalSoldRevenue - $totalBoughtCost, 2);
        $profitMarginPct = $costedSoldRevenue > 0
            ? round(($grossProfit / $costedSoldRevenue) * 100, 1)
            : 0.0;

        return [
            'trips_count' => (int) ($purchaseAgg->trips_count ?? 0),
            'orders_count' => $soldOrdersCount,
            'bought_qty' => $boughtQtyTotal,
            'empty_returned_qty' => (int) ($purchaseAgg->empty_returned_qty ?? 0),
            'bought_subtotal' => round((float) ($purchaseAgg->bought_subtotal ?? 0), 2),
            'van_fare_total' => round((float) ($purchaseAgg->van_fare_total ?? 0), 2),
            'total_bought_cost' => $totalBoughtCost,
            'total_paid' => round((float) ($purchaseAgg->total_paid ?? 0), 2),
            'total_due' => round((float) ($purchaseAgg->total_due ?? 0), 2),
            'sold_qty' => $totalSoldQty,
            'total_sold_revenue' => $totalSoldRevenue,
            'qty_diff' => $boughtQtyTotal - $totalSoldQty,
            'estimated_sold_cost' => $estimatedSoldCost,
            'gross_profit' => $grossProfit,
            'cash_flow_diff' => $cashFlowDiff,
            'profit_margin_pct' => $profitMarginPct,
            'products' => $productRows,
        ];
    }

    private function productKey(?int $productId, string $productName): string
    {
        return $productId !== null ? 'id:'.$productId : 'name:'.strtolower(trim($productName));
    }

    /**
     * @return array<string, mixed>
     */
    private function serializePurchase(DealerPurchase $p): array
    {
        $typeEnum = ProductType::tryFrom($p->product_type);

        return [
            'id' => $p->id,
            'product_id' => $p->product_id,
            'product_name' => $p->product_name,
            'product_type' => $p->product_type,
            'type_label' => $typeEnum?->label() ?? ucfirst($p->product_type),
            'dealer_name' => $p->dealer_name,
            'van_number' => $p->van_number,
            'invoice_no' => $p->invoice_no,
            'quantity' => (int) $p->quantity,
            'empty_returned' => (int) $p->empty_returned,
            'unit_buy_price' => (float) $p->unit_buy_price,
            'van_fare' => (float) $p->van_fare,
            'total_cost' => (float) $p->total_cost,
            'payment_method' => $p->payment_method,
            'paid_amount' => (float) $p->paid_amount,
            'due_amount' => (float) $p->due_amount,
            'purchased_at' => $p->purchased_at?->toDateString(),
            'purchased_at_label' => $p->purchased_at?->format('d M Y'),
            'notes' => $p->notes,
            'current_sell_price' => $p->product ? (float) $p->product->current_price : null,
        ];
    }
}
