<?php

namespace App\Modules\Customer\Http\Controllers\Admin;

use App\Core\Support\Phone;
use App\Http\Controllers\Controller;
use App\Modules\Customer\Http\Requests\Admin\UpdateCustomerRequest;
use App\Modules\Customer\Models\Customer;
use App\Modules\Order\Enums\OrderStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $area = trim((string) $request->query('area', ''));

        $query = Customer::query()
            ->with('user')
            ->search($search)
            ->withCount('orders')
            ->withSum([
                'orders as total_spent' => fn ($q) => $q->where('status', '!=', OrderStatus::Cancelled->value),
            ], 'total')
            ->withMax('orders', 'created_at');

        if ($area !== '') {
            $query->where('area', $area);
        }

        $customers = $query->latest('id')->paginate(15)->withQueryString();

        $areas = Customer::query()
            ->whereNotNull('area')
            ->where('area', '!=', '')
            ->distinct()
            ->orderBy('area')
            ->pluck('area');

        return view('admin.customers.index', [
            'customers' => $customers,
            'areas' => $areas,
            'filters' => [
                'search' => $search,
                'area' => $area,
            ],
        ]);
    }

    /** Debounced AJAX lookup for the phone-in order form. */
    public function lookup(Request $request): JsonResponse
    {
        $phone = Phone::normalize($request->query('phone'));

        if ($phone === null) {
            return response()->json(['found' => false]);
        }

        $customer = Customer::query()
            ->where('phone', $phone)
            ->withCount('orders')
            ->first();

        if ($customer === null) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'alt_phone' => $customer->alt_phone,
                'address' => $customer->address,
                'area' => $customer->area,
                'landmark' => $customer->landmark,
                'lat' => $customer->lat,
                'lng' => $customer->lng,
                'orders_count' => $customer->orders_count,
            ],
        ]);
    }

    public function show(Customer $customer): View
    {
        $customer->load('user');

        $orders = $customer->orders()
            ->with(['rider:id,name,phone', 'items:id,order_id,product_name,quantity'])
            ->latest('id')
            ->paginate(10);

        $stats = $customer->orders()
            ->selectRaw(
                'COUNT(*) as total_orders, COALESCE(SUM(CASE WHEN status != ? THEN total ELSE 0 END), 0) as total_spent',
                [OrderStatus::Cancelled->value]
            )
            ->first();

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $orders,
            'totalOrders' => (int) ($stats->total_orders ?? 0),
            'totalSpent' => (float) ($stats->total_spent ?? 0),
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('admin.customers.edit', ['customer' => $customer]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return redirect()
            ->route('admin.customers.show', $customer)
            ->with('success', "Customer {$customer->name} updated.");
    }
}
