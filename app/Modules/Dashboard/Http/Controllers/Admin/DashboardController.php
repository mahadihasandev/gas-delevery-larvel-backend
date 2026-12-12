<?php

namespace App\Modules\Dashboard\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Payment\Enums\PaymentMethod;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function root(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null && $user->canAccessDashboard()) {
            return redirect()->route($user->firstPermittedDashboardRoute());
        }

        return redirect()->route('admin.dashboard');
    }

    public function index(): View
    {
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        $ordersByStatusCounts = Order::query()
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->selectRaw('status, COUNT(*) as aggregate_count')
            ->groupBy('status')
            ->pluck('aggregate_count', 'status');

        $ordersByStatus = collect(OrderStatus::cases())->mapWithKeys(fn (OrderStatus $status) => [
            $status->value => [
                'enum' => $status,
                'count' => (int) ($ordersByStatusCounts[$status->value] ?? 0),
            ],
        ]);

        $totalOrdersToday = $ordersByStatus->sum('count');

        $deliveredStats = Order::query()
            ->where('status', OrderStatus::Delivered->value)
            ->whereBetween('delivered_at', [$todayStart, $todayEnd])
            ->selectRaw('COUNT(*) as delivered_count, COALESCE(SUM(total), 0) as revenue_total')
            ->first();

        $paymentsToday = Payment::query()
            ->whereBetween('collected_at', [$todayStart, $todayEnd])
            ->whereIn('status', [
                PaymentStatus::Collected->value,
                PaymentStatus::Verified->value,
                PaymentStatus::PendingVerification->value,
            ])
            ->selectRaw('method, status, COALESCE(SUM(amount), 0) as total_amount')
            ->groupBy('method', 'status')
            ->get();

        $cashCollectedToday = (float) $paymentsToday
            ->where('method', PaymentMethod::Cash)
            ->sum('total_amount');

        $bkashVerifiedToday = (float) $paymentsToday
            ->where('method', PaymentMethod::Bkash)
            ->where('status', PaymentStatus::Verified)
            ->sum('total_amount');

        $bkashPendingToday = (float) $paymentsToday
            ->where('method', PaymentMethod::Bkash)
            ->where('status', PaymentStatus::PendingVerification)
            ->sum('total_amount');

        $pendingBkashSummary = Payment::query()
            ->pendingBkash()
            ->selectRaw('COUNT(*) as pending_count, COALESCE(SUM(amount), 0) as pending_amount')
            ->first();

        $riderStats = User::query()
            ->riders()
            ->active()
            ->selectRaw('COUNT(*) as total_riders, COALESCE(SUM(CASE WHEN is_on_duty = true THEN 1 ELSE 0 END), 0) as on_duty_count')
            ->first();

        $totalCashHeldByRiders = (float) Payment::query()
            ->where('method', PaymentMethod::Cash->value)
            ->whereNull('cash_settlement_id')
            ->whereNotNull('collected_by')
            ->sum('amount');

        $staleProducts = Product::query()
            ->active()
            ->with('brand:id,name')
            ->where(function ($query) use ($todayStart): void {
                $query->whereNull('price_updated_at')
                    ->orWhere('price_updated_at', '<', $todayStart);
            })
            ->ordered()
            ->get(['id', 'brand_id', 'name', 'type', 'current_price', 'price_updated_at']);

        $recentOrders = Order::query()
            ->with(['customer:id,name,phone,area', 'rider:id,name,phone'])
            ->latest('id')
            ->limit(8)
            ->get();

        return view('admin.dashboard.index', [
            'ordersByStatus' => $ordersByStatus,
            'totalOrdersToday' => $totalOrdersToday,
            'deliveredCountToday' => (int) ($deliveredStats->delivered_count ?? 0),
            'revenueToday' => (float) ($deliveredStats->revenue_total ?? 0),
            'cashCollectedToday' => $cashCollectedToday,
            'bkashVerifiedToday' => $bkashVerifiedToday,
            'bkashPendingToday' => $bkashPendingToday,
            'pendingBkashCount' => (int) ($pendingBkashSummary->pending_count ?? 0),
            'pendingBkashAmount' => (float) ($pendingBkashSummary->pending_amount ?? 0),
            'ridersOnDuty' => (int) ($riderStats->on_duty_count ?? 0),
            'totalActiveRiders' => (int) ($riderStats->total_riders ?? 0),
            'totalCashHeldByRiders' => $totalCashHeldByRiders,
            'staleProducts' => $staleProducts,
            'recentOrders' => $recentOrders,
        ]);
    }
}
