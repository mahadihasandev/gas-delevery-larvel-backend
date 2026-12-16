<?php

namespace App\Modules\Dashboard\Http\Controllers\Api;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Http\Concerns\ApiResponses;
use App\Core\Support\CacheKeys;
use App\Http\Controllers\Controller;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Banner;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Customer\Models\Customer;
use App\Modules\Order\Actions\CreateOrderAction;
use App\Modules\Order\Enums\OrderPaymentStatus;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Http\Resources\OrderResource;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderItem;
use App\Modules\Payment\Enums\PaymentMethod;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Extended Mobile Dashboard REST APIs for Phone Orders, Customer Editing,
 * Gas Brands, App Categories, and Home Banners.
 */
class AdminCatalogAndOrderApiController extends Controller
{
    use ApiResponses;

    // ---- Sales Accounts Ledger (Today / This Month / All Time) -------------

    public function salesAccounts(): JsonResponse
    {
        $now = now();

        return $this->success([
            'generated_at' => $now->toIso8601String(),
            'today_label' => $now->format('d M Y'),
            'month_label' => $now->format('F Y'),
            'today' => $this->buildSalesPeriod($now->copy()->startOfDay()),
            'this_month' => $this->buildSalesPeriod($now->copy()->startOfMonth()),
            'all_time' => $this->buildSalesPeriod(null),
        ]);
    }

    private function buildSalesPeriod(?CarbonInterface $from): array
    {
        $orderQuery = Order::query()
            ->where('status', '!=', OrderStatus::Cancelled->value);

        if ($from !== null) {
            $orderQuery->where('created_at', '>=', $from);
        }

        $orderStats = (clone $orderQuery)
            ->selectRaw(
                "COUNT(*) as orders_count, ".
                "SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as delivered_count, ".
                "COALESCE(SUM(subtotal), 0) as items_subtotal, ".
                "COALESCE(SUM(delivery_fee), 0) as delivery_fees, ".
                "COALESCE(SUM(discount), 0) as discounts, ".
                "COALESCE(SUM(total), 0) as net_revenue",
                [OrderStatus::Delivered->value]
            )
            ->first();

        $itemQuery = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', OrderStatus::Cancelled->value);

        if ($from !== null) {
            $itemQuery->where('orders.created_at', '>=', $from);
        }

        $rows = $itemQuery
            ->selectRaw(
                'order_items.product_id, order_items.product_name, order_items.product_type, '.
                'SUM(order_items.quantity) as qty_sold, '.
                'COALESCE(SUM(order_items.line_total), 0) as total_sales, '.
                'COUNT(DISTINCT order_items.order_id) as orders_count'
            )
            ->groupBy('order_items.product_id', 'order_items.product_name', 'order_items.product_type')
            ->orderByDesc('total_sales')
            ->orderByDesc('qty_sold')
            ->orderBy('order_items.product_name')
            ->get();

        $items = $rows->map(function ($row): array {
            $qty = (int) $row->qty_sold;
            $sales = round((float) $row->total_sales, 2);
            $typeValue = (string) ($row->product_type instanceof ProductType ? $row->product_type->value : $row->product_type);
            $typeEnum = ProductType::tryFrom($typeValue);

            return [
                'product_id' => $row->product_id !== null ? (int) $row->product_id : null,
                'product_name' => (string) $row->product_name,
                'product_type' => $typeValue,
                'type_label' => $typeEnum?->label() ?? ucfirst($typeValue),
                'qty_sold' => $qty,
                'orders_count' => (int) $row->orders_count,
                'avg_unit_price' => $qty > 0 ? round($sales / $qty, 2) : 0.0,
                'total_sales' => $sales,
            ];
        })->values()->all();

        $totalQty = array_sum(array_column($items, 'qty_sold'));
        $itemsTotal = round(array_sum(array_column($items, 'total_sales')), 2);

        return [
            'orders_count' => (int) ($orderStats->orders_count ?? 0),
            'delivered_count' => (int) ($orderStats->delivered_count ?? 0),
            'total_qty' => (int) $totalQty,
            'items_subtotal' => $itemsTotal,
            'delivery_fees' => round((float) ($orderStats->delivery_fees ?? 0), 2),
            'discounts' => round((float) ($orderStats->discounts ?? 0), 2),
            'net_revenue' => round((float) ($orderStats->net_revenue ?? 0), 2),
            'items' => $items,
        ];
    }

    public function storeManualSale(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'unit_price' => ['nullable', 'numeric', 'gt:0', 'max:1000000'],
            'payment_method' => ['nullable', Rule::in([PaymentMethod::Cash->value, PaymentMethod::Bkash->value])],
            'sale_date' => ['nullable', 'date'],
            'buyer_name' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        /** @var Product $product */
        $product = Product::query()->with('brand:id,name')->findOrFail((int) $validated['product_id']);
        $quantity = (int) $validated['quantity'];
        $unitPrice = round((float) ($validated['unit_price'] ?? $product->current_price), 2);
        if ($unitPrice <= 0) {
            throw BusinessRuleException::because('Unit price must be greater than zero.');
        }

        $lineTotal = round($unitPrice * $quantity, 2);
        $paymentMethod = PaymentMethod::from((string) ($validated['payment_method'] ?? PaymentMethod::Cash->value));
        $saleAt = ! empty($validated['sale_date'])
            ? Carbon::parse((string) $validated['sale_date'])->setTimeFrom(now())
            : now();

        $buyerName = trim((string) ($validated['buyer_name'] ?? ''));
        $rawNotes = trim((string) ($validated['notes'] ?? ''));
        $noteParts = array_filter([
            'Manual Counter Sale',
            $buyerName !== '' ? "Buyer: {$buyerName}" : null,
            $rawNotes !== '' ? $rawNotes : null,
        ]);
        $finalNotes = implode(' · ', $noteParts);

        $productDisplayName = $product->brand
            ? "{$product->brand->name} {$product->name}"
            : $product->name;

        $order = DB::transaction(function () use (
            $request, $product, $productDisplayName, $quantity, $unitPrice,
            $lineTotal, $paymentMethod, $saleAt, $finalNotes
        ): Order {
            $walkInCustomer = Customer::query()->firstOrCreate(
                ['phone' => '01000000000'],
                [
                    'name' => 'Counter Sale (দোকান বিক্রি)',
                    'address' => 'Shop Counter',
                    'area' => 'Counter',
                ]
            );

            $order = Order::create([
                'code' => 'TMP-'.bin2hex(random_bytes(8)),
                'customer_id' => $walkInCustomer->id,
                'created_by' => $request->user()->id,
                'status' => OrderStatus::Delivered,
                'payment_method' => $paymentMethod,
                'payment_status' => OrderPaymentStatus::Paid,
                'delivery_address' => 'Shop Counter',
                'delivery_area' => 'Counter',
                'subtotal' => $lineTotal,
                'delivery_fee' => 0,
                'discount' => 0,
                'total' => $lineTotal,
                'amount_paid' => $lineTotal,
                'empty_cylinders_expected' => $product->type === ProductType::Refill ? $quantity : 0,
                'empty_cylinders_received' => $product->type === ProductType::Refill ? $quantity : 0,
                'delivered_at' => $saleAt,
                'notes' => $finalNotes,
            ]);

            $order->forceFill([
                'code' => Order::makeCode($order->id),
                'created_at' => $saleAt,
            ])->saveQuietly();

            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $productDisplayName,
                'product_type' => $product->type,
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
            ]);

            Payment::create([
                'order_id' => $order->id,
                'method' => $paymentMethod,
                'status' => PaymentStatus::Verified,
                'amount' => $lineTotal,
                'collected_by' => $request->user()->id,
                'verified_by' => $request->user()->id,
                'collected_at' => $saleAt,
                'verified_at' => $saleAt,
            ]);

            return $order;
        });

        return $this->success([
            'order_code' => $order->code,
            'product_name' => $productDisplayName,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total' => $lineTotal,
            'payment_method' => $paymentMethod->value,
        ], "{$quantity}× {$productDisplayName} বিক্রি সেভ হয়েছে।", 201);
    }

    // ---- Phone Order Creation & Customer Lookup ----------------------------

    public function lookupCustomer(Request $request): JsonResponse
    {
        $raw = preg_replace('/\D+/', '', (string) $request->query('phone', ''));
        if (strlen($raw) < 6) {
            return $this->success(null);
        }

        $customer = Customer::query()
            ->where('phone', 'like', '%'.$raw.'%')
            ->latest('id')
            ->first();

        if ($customer === null) {
            return $this->success(null);
        }

        return $this->success([
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'address' => $customer->address,
            'area' => $customer->area,
            'landmark' => $customer->landmark,
        ]);
    }

    public function storeOrder(Request $request, CreateOrderAction $action): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'min:7', 'max:25'],
            'delivery_address' => ['required', 'string', 'max:500'],
            'delivery_area' => ['nullable', 'string', 'max:100'],
            'delivery_landmark' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'delivery_fee' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'rider_id' => ['nullable', 'integer', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $order = $action->execute([
            'customer' => [
                'name' => trim((string) $validated['customer_name']),
                'phone' => trim((string) $validated['customer_phone']),
                'address' => trim((string) $validated['delivery_address']),
                'area' => isset($validated['delivery_area']) && trim((string) $validated['delivery_area']) !== ''
                    ? trim((string) $validated['delivery_area'])
                    : null,
                'landmark' => isset($validated['delivery_landmark']) && trim((string) $validated['delivery_landmark']) !== ''
                    ? trim((string) $validated['delivery_landmark'])
                    : null,
            ],
            'items' => $validated['items'],
            'delivery_fee' => $validated['delivery_fee'] ?? config('gasdelivery.delivery_fee', 0),
            'discount' => $validated['discount'] ?? 0,
            'rider_id' => $validated['rider_id'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ], $request->user());

        $order->load(['customer', 'rider', 'items', 'latestPayment']);

        return $this->success(
            OrderResource::make($order)->resolve(),
            "Order {$order->code} created.",
            201
        );
    }

    public function updateCustomer(Request $request, Customer $customer): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'min:7', 'max:25', Rule::unique('customers', 'phone')->ignore($customer->id)],
            'address' => ['required', 'string', 'max:500'],
            'area' => ['nullable', 'string', 'max:100'],
            'landmark' => ['nullable', 'string', 'max:255'],
        ]);

        $customer->update([
            'name' => trim((string) $validated['name']),
            'phone' => trim((string) $validated['phone']),
            'address' => trim((string) $validated['address']),
            'area' => isset($validated['area']) && trim((string) $validated['area']) !== ''
                ? trim((string) $validated['area'])
                : null,
            'landmark' => isset($validated['landmark']) && trim((string) $validated['landmark']) !== ''
                ? trim((string) $validated['landmark'])
                : null,
        ]);

        return $this->success([
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'address' => $customer->address,
            'area' => $customer->area,
            'landmark' => $customer->landmark,
        ], "Customer {$customer->name} updated.");
    }

    // ---- Gas Brands --------------------------------------------------------

    public function brands(): JsonResponse
    {
        $brands = Brand::query()
            ->withCount('products')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return $this->success(
            $brands->map(fn (Brand $brand): array => $this->serializeBrand($brand))->values()->all()
        );
    }

    public function storeBrand(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('brands', 'name')],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $name = trim((string) $validated['name']);
        $slug = $this->uniqueBrandSlug($name);

        $brand = Brand::create([
            'name' => $name,
            'slug' => $slug,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);
        $brand->loadCount('products');
        Cache::forget(CacheKeys::activeProducts());

        return $this->success($this->serializeBrand($brand), "Brand {$brand->name} added.", 201);
    }

    public function updateBrand(Request $request, Brand $brand): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('brands', 'name')->ignore($brand->id)],
        ]);

        $name = trim((string) $validated['name']);
        $brand->update([
            'name' => $name,
            'slug' => $this->uniqueBrandSlug($name, $brand->id),
        ]);
        $brand->loadCount('products');
        Cache::forget(CacheKeys::activeProducts());

        return $this->success($this->serializeBrand($brand), "Brand renamed to {$brand->name}.");
    }

    public function toggleBrand(Brand $brand): JsonResponse
    {
        $brand->update(['is_active' => ! $brand->is_active]);
        $brand->loadCount('products');
        Cache::forget(CacheKeys::activeProducts());

        return $this->success(
            $this->serializeBrand($brand),
            $brand->is_active ? "{$brand->name} activated." : "{$brand->name} deactivated."
        );
    }

    public function destroyBrand(Brand $brand): JsonResponse
    {
        if ($brand->products()->exists()) {
            throw BusinessRuleException::because('Cannot delete a brand that still has products attached.');
        }

        $name = $brand->name;
        $brand->delete();
        Cache::forget(CacheKeys::activeProducts());

        return $this->success(null, "Brand {$name} deleted.");
    }

    // ---- App Categories ----------------------------------------------------

    public function categories(): JsonResponse
    {
        $categories = Category::query()
            ->roots()
            ->ordered()
            ->with(['brand:id,name', 'children.brand:id,name'])
            ->get();

        $brands = Brand::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return $this->success([
            'categories' => $categories->map(fn (Category $cat): array => $this->serializeCategory($cat))->values()->all(),
            'brands' => $brands->map(fn (Brand $b): array => ['id' => $b->id, 'name' => $b->name])->values()->all(),
        ]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'name' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'is_accordion' => ['sometimes', 'boolean'],
            'filter_type' => ['required', Rule::in(['refill', 'package', 'accessory', 'all'])],
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')],
            'search_keyword' => ['nullable', 'string', 'max:100'],
            'image_data' => ['nullable', 'string', 'max:320000'], // <200KB base64 data URI
            'image_url' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $imagePath = $this->resolveDataOrUrlImage($validated['image_data'] ?? null, $validated['image_url'] ?? null, 200);
        $parentId = $validated['parent_id'] ?? null;

        $sortOrder = array_key_exists('sort_order', $validated) && $validated['sort_order'] !== null
            ? (int) $validated['sort_order']
            : ((int) Category::query()->where('parent_id', $parentId)->max('sort_order')) + 1;

        $category = Category::create([
            'parent_id' => $parentId,
            'name' => trim((string) $validated['name']),
            'slug' => $this->uniqueCategorySlug((string) $validated['name']),
            'subtitle' => isset($validated['subtitle']) && trim((string) $validated['subtitle']) !== ''
                ? trim((string) $validated['subtitle'])
                : null,
            'image_path' => $imagePath,
            'is_accordion' => $parentId ? false : (bool) ($validated['is_accordion'] ?? false),
            'filter_type' => (string) $validated['filter_type'],
            'brand_id' => $validated['brand_id'] ?? null,
            'search_keyword' => isset($validated['search_keyword']) && trim((string) $validated['search_keyword']) !== ''
                ? trim((string) $validated['search_keyword'])
                : null,
            'sort_order' => $sortOrder,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        $category->load(['brand:id,name', 'children.brand:id,name']);

        return $this->success($this->serializeCategory($category), "Category {$category->name} created.", 201);
    }

    public function updateCategory(Request $request, Category $category): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'is_accordion' => ['sometimes', 'boolean'],
            'filter_type' => ['required', Rule::in(['refill', 'package', 'accessory', 'all'])],
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')],
            'search_keyword' => ['nullable', 'string', 'max:100'],
            'image_data' => ['nullable', 'string', 'max:320000'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $newImg = $this->resolveDataOrUrlImage($validated['image_data'] ?? null, $validated['image_url'] ?? null, 200);

        $category->update([
            'name' => trim((string) $validated['name']),
            'subtitle' => isset($validated['subtitle']) && trim((string) $validated['subtitle']) !== ''
                ? trim((string) $validated['subtitle'])
                : null,
            'image_path' => $newImg ?? $category->image_path,
            'is_accordion' => $category->parent_id ? false : (bool) ($validated['is_accordion'] ?? $category->is_accordion),
            'filter_type' => (string) $validated['filter_type'],
            'brand_id' => $validated['brand_id'] ?? null,
            'search_keyword' => isset($validated['search_keyword']) && trim((string) $validated['search_keyword']) !== ''
                ? trim((string) $validated['search_keyword'])
                : null,
            'sort_order' => (int) ($validated['sort_order'] ?? $category->sort_order),
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $category->is_active,
        ]);

        $category->load(['brand:id,name', 'children.brand:id,name']);

        return $this->success($this->serializeCategory($category), "Category {$category->name} updated.");
    }

    public function toggleCategory(Category $category): JsonResponse
    {
        $category->update(['is_active' => ! $category->is_active]);
        $category->load(['brand:id,name', 'children.brand:id,name']);

        return $this->success(
            $this->serializeCategory($category),
            $category->is_active ? "{$category->name} activated." : "{$category->name} hidden."
        );
    }

    public function destroyCategory(Category $category): JsonResponse
    {
        $name = $category->name;
        $category->delete();

        return $this->success(null, "Category {$name} deleted.");
    }

    // ---- Home Banners ------------------------------------------------------

    public function banners(): JsonResponse
    {
        $banners = Banner::query()->ordered()->get();

        return $this->success(
            $banners->map(fn (Banner $banner): array => $this->serializeBanner($banner))->values()->all()
        );
    }

    public function storeBanner(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'tag' => ['nullable', 'string', 'max:60'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'cta_label' => ['nullable', 'string', 'max:60'],
            'action_type' => ['required', Rule::in(['refill', 'package', 'accessories', 'orders', 'none'])],
            'image_data' => ['nullable', 'string', 'max:750000'], // <500KB base64 data URI
            'image_url' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $imagePath = $this->resolveDataOrUrlImage($validated['image_data'] ?? null, $validated['image_url'] ?? null, 500);
        if ($imagePath === null) {
            return $this->error('Please pick a banner image or provide an image URL.', 422, ['image_url' => ['Banner image is required.']]);
        }

        $sortOrder = array_key_exists('sort_order', $validated) && $validated['sort_order'] !== null
            ? (int) $validated['sort_order']
            : ((int) Banner::query()->max('sort_order')) + 1;

        $banner = Banner::create([
            'title' => trim((string) $validated['title']),
            'tag' => isset($validated['tag']) && trim((string) $validated['tag']) !== '' ? trim((string) $validated['tag']) : null,
            'subtitle' => isset($validated['subtitle']) && trim((string) $validated['subtitle']) !== '' ? trim((string) $validated['subtitle']) : null,
            'cta_label' => isset($validated['cta_label']) && trim((string) $validated['cta_label']) !== '' ? trim((string) $validated['cta_label']) : null,
            'action_type' => (string) $validated['action_type'],
            'image_path' => $imagePath,
            'sort_order' => $sortOrder,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return $this->success($this->serializeBanner($banner), "Banner {$banner->title} published.", 201);
    }

    public function toggleBanner(Banner $banner): JsonResponse
    {
        $banner->update(['is_active' => ! $banner->is_active]);

        return $this->success(
            $this->serializeBanner($banner),
            $banner->is_active ? 'Banner activated.' : 'Banner hidden.'
        );
    }

    public function destroyBanner(Banner $banner): JsonResponse
    {
        $title = $banner->title;
        $banner->delete();

        return $this->success(null, "Banner {$title} deleted.");
    }

    // ---- Serializers & Helpers ---------------------------------------------

    private function serializeBrand(Brand $brand): array
    {
        return [
            'id' => $brand->id,
            'name' => $brand->name,
            'slug' => $brand->slug,
            'is_active' => (bool) $brand->is_active,
            'products_count' => (int) ($brand->products_count ?? 0),
        ];
    }

    private function serializeCategory(Category $cat): array
    {
        return [
            'id' => $cat->id,
            'parent_id' => $cat->parent_id,
            'name' => $cat->name,
            'subtitle' => $cat->subtitle,
            'image_url' => $cat->imageUrl(),
            'is_accordion' => (bool) $cat->is_accordion,
            'filter_type' => $cat->filter_type,
            'brand_id' => $cat->brand_id,
            'brand_name' => $cat->brand?->name,
            'search_keyword' => $cat->search_keyword,
            'sort_order' => (int) $cat->sort_order,
            'is_active' => (bool) $cat->is_active,
            'children_count' => $cat->relationLoaded('children') ? $cat->children->count() : 0,
        ];
    }

    private function serializeBanner(Banner $banner): array
    {
        return [
            'id' => $banner->id,
            'tag' => $banner->tag,
            'title' => $banner->title,
            'subtitle' => $banner->subtitle,
            'cta_label' => $banner->cta_label,
            'action_type' => $banner->action_type,
            'image_url' => $banner->imageUrl(),
            'sort_order' => (int) $banner->sort_order,
            'is_active' => (bool) $banner->is_active,
        ];
    }

    private function resolveDataOrUrlImage(?string $imageData, ?string $imageUrl, int $maxKb): ?string
    {
        $data = trim((string) ($imageData ?? ''));
        if ($data !== '') {
            if (! preg_match('#^data:image/(jpeg|jpg|png|webp);base64,([A-Za-z0-9+/=]+)$#', $data, $matches)) {
                throw BusinessRuleException::because('Invalid image format. Use JPEG, PNG, or WebP.');
            }
            $binary = base64_decode($matches[2], true);
            if ($binary === false || strlen($binary) > ($maxKb * 1024)) {
                throw BusinessRuleException::because("Image must be under {$maxKb} KB.");
            }

            return $data;
        }

        $url = trim((string) ($imageUrl ?? ''));

        return $url !== '' ? $url : null;
    }

    private function uniqueBrandSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'brand';
        $slug = $base;
        $i = 2;
        while (
            Brand::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    private function uniqueCategorySlug(string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;
        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
