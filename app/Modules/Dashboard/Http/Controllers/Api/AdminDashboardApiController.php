<?php

namespace App\Modules\Dashboard\Http\Controllers\Api;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Http\Concerns\ApiResponses;
use App\Core\Support\CacheKeys;
use App\Core\Support\Money;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Auth\Enums\Permission;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Catalog\Actions\UpdateProductPricesAction;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductPrice;
use App\Modules\Customer\Models\Customer;
use App\Modules\Order\Actions\AssignRiderAction;
use App\Modules\Order\Actions\CancelOrderAction;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Http\Resources\OrderResource;
use App\Modules\Order\Models\Order;
use App\Modules\Payment\Actions\ReviewBkashPaymentAction;
use App\Modules\Payment\Enums\PaymentMethod;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Rider\Actions\SettleRiderCashAction;
use App\Modules\Tracking\Models\RiderLocation;
use App\Modules\Auth\Http\Resources\AdminProfileResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Mobile Dashboard REST API for signed-in Admin and Manager accounts.
 * Reuses the exact same domain actions and permission boundaries as the web Blade dashboard.
 */
class AdminDashboardApiController extends Controller
{
    use ApiResponses;

    public function me(Request $request): JsonResponse
    {
        return $this->success(AdminProfileResource::make($request->user()));
    }

    public function updateProfile(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:25'],
            'current_password' => ['nullable', 'string', 'max:100'],
            'new_password' => ['nullable', 'string', 'min:6', 'max:100'],
        ]);

        $updates = [
            'name' => trim((string) $validated['name']),
            'phone' => isset($validated['phone']) && trim((string) $validated['phone']) !== ''
                ? trim((string) $validated['phone'])
                : null,
        ];

        $newPassword = (string) ($validated['new_password'] ?? '');
        if ($newPassword !== '') {
            $currentPassword = (string) ($validated['current_password'] ?? '');
            if ($currentPassword === '' || ! Hash::check($currentPassword, $user->password)) {
                return $this->error(
                    'Current password is incorrect.',
                    422,
                    ['current_password' => ['Current password is incorrect.']]
                );
            }
            $updates['password'] = $newPassword;
        }

        $user->update($updates);
        $user->refresh();

        return $this->success(
            AdminProfileResource::make($user)->resolve(),
            $newPassword !== '' ? 'Profile & password updated.' : 'Profile updated.'
        );
    }

    public function accounts(Request $request): JsonResponse
    {
        $roleFilter = trim((string) $request->query('role', ''));
        $search = trim((string) $request->query('search', ''));

        $query = User::query()
            ->whereIn('role', [UserRole::Admin->value, UserRole::Manager->value, UserRole::Rider->value])
            ->withCount('activeOrders')
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'manager' THEN 2 WHEN 'rider' THEN 3 ELSE 4 END")
            ->orderByDesc('is_active')
            ->orderBy('name');

        if ($roleFilter !== '' && in_array($roleFilter, ['admin', 'manager', 'rider'], true)) {
            $query->where('role', $roleFilter);
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            });
        }

        $accounts = $query->limit(100)->get();
        $meId = $request->user()?->id;

        $permissionLabels = [];
        foreach (Permission::cases() as $perm) {
            $permissionLabels[$perm->value] = $perm->label();
        }

        return $this->success([
            'accounts' => $accounts->map(fn (User $account): array => $this->serializeAccount($account, $meId))->values()->all(),
            'defaults_by_role' => Permission::defaultsByRoleMap(),
            'allowed_by_role' => Permission::allowedByRoleMap(),
            'permission_labels' => $permissionLabels,
        ]);
    }

    public function storeAccount(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:25', Rule::unique('users', 'phone')],
            'role' => ['required', Rule::in([UserRole::Admin->value, UserRole::Manager->value, UserRole::Rider->value])],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $role = UserRole::from((string) $validated['role']);
        $permissions = array_key_exists('permissions', $validated) && $validated['permissions'] !== null
            ? Permission::sanitizeForRole($role, $validated['permissions'])
            : null;

        $account = User::create([
            'name' => trim((string) $validated['name']),
            'email' => strtolower(trim((string) $validated['email'])),
            'phone' => isset($validated['phone']) && trim((string) $validated['phone']) !== ''
                ? trim((string) $validated['phone'])
                : null,
            'role' => $role,
            'permissions' => $permissions,
            'password' => (string) $validated['password'],
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);
        $account->forceFill(['email_verified_at' => now()])->save();

        return $this->success(
            $this->serializeAccount($account, $request->user()?->id),
            "{$role->label()} account created for {$account->name}.",
            201
        );
    }

    public function updateAccount(Request $request, User $account): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($account->id)],
            'phone' => ['nullable', 'string', 'max:25', Rule::unique('users', 'phone')->ignore($account->id)],
            'role' => ['required', Rule::in([UserRole::Admin->value, UserRole::Manager->value, UserRole::Rider->value])],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $newRole = UserRole::from((string) $validated['role']);
        $isActive = array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : (bool) $account->is_active;
        $isSelf = $request->user()?->id === $account->id;

        if ($isSelf && $newRole !== UserRole::Admin) {
            throw BusinessRuleException::because('You cannot change your own Admin role.');
        }

        if ($isSelf && ! $isActive) {
            throw BusinessRuleException::because('You cannot deactivate your own account.');
        }

        if ($account->isAdmin() && ($newRole !== UserRole::Admin || ! $isActive)) {
            $otherActiveAdmins = User::query()
                ->where('role', UserRole::Admin->value)
                ->where('is_active', true)
                ->where('id', '!=', $account->id)
                ->count();

            if ($otherActiveAdmins === 0) {
                throw BusinessRuleException::because('At least one active Admin account must remain in the system.');
            }
        }

        $permissions = array_key_exists('permissions', $validated)
            ? ($validated['permissions'] !== null ? Permission::sanitizeForRole($newRole, $validated['permissions']) : null)
            : $account->permissions;

        if ($isSelf && $permissions !== null && ! in_array(Permission::EmployeesManage->value, $permissions, true)) {
            $permissions[] = Permission::EmployeesManage->value;
        }

        $payload = [
            'name' => trim((string) $validated['name']),
            'email' => strtolower(trim((string) $validated['email'])),
            'phone' => isset($validated['phone']) && trim((string) $validated['phone']) !== ''
                ? trim((string) $validated['phone'])
                : null,
            'role' => $newRole,
            'permissions' => $permissions,
            'is_active' => $isActive,
        ];

        $newPassword = (string) ($validated['password'] ?? '');
        if ($newPassword !== '') {
            $payload['password'] = $newPassword;
        }

        $account->update($payload);

        if (! $isActive) {
            $account->tokens()->delete();
        }

        $account->refresh();

        return $this->success(
            $this->serializeAccount($account, $request->user()?->id),
            "{$account->name} updated."
        );
    }

    public function toggleAccount(Request $request, User $account): JsonResponse
    {
        if ($request->user()?->id === $account->id) {
            throw BusinessRuleException::because('You cannot deactivate your own account.');
        }

        if ($account->isAdmin() && $account->is_active) {
            $otherActiveAdmins = User::query()
                ->where('role', UserRole::Admin->value)
                ->where('is_active', true)
                ->where('id', '!=', $account->id)
                ->count();

            if ($otherActiveAdmins === 0) {
                throw BusinessRuleException::because('At least one active Admin account must remain.');
            }
        }

        $account->update(['is_active' => ! $account->is_active]);

        if (! $account->is_active) {
            $account->tokens()->delete();
        }

        return $this->success(
            $this->serializeAccount($account, $request->user()?->id),
            $account->is_active ? "{$account->name} activated." : "{$account->name} deactivated."
        );
    }

    public function destroyAccount(Request $request, User $account): JsonResponse
    {
        if ($request->user()?->id === $account->id) {
            throw BusinessRuleException::because('You cannot delete your own account.');
        }

        if ($account->isAdmin()) {
            $otherActiveAdmins = User::query()
                ->where('role', UserRole::Admin->value)
                ->where('is_active', true)
                ->where('id', '!=', $account->id)
                ->count();

            if ($otherActiveAdmins === 0) {
                throw BusinessRuleException::because('At least one active Admin account must remain.');
            }
        }

        $name = $account->name;
        $account->tokens()->delete();
        $account->delete();

        return $this->success(null, "{$name} deleted.");
    }

    private function serializeAccount(User $account, ?int $meId): array
    {
        return [
            'id' => $account->id,
            'name' => $account->name,
            'email' => $account->email,
            'phone' => $account->phone,
            'role' => $account->role->value,
            'role_label' => $account->role->label(),
            'is_active' => (bool) $account->is_active,
            'is_self' => $meId !== null && $account->id === $meId,
            'active_orders_count' => (int) ($account->active_orders_count ?? 0),
            'permissions' => $account->effectivePermissions(),
        ];
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return $this->success(null, 'Signed out successfully.');
    }

    public function overview(): JsonResponse
    {
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        $ordersByStatusCounts = Order::query()
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->selectRaw('status, COUNT(*) as aggregate_count')
            ->groupBy('status')
            ->pluck('aggregate_count', 'status');

        $ordersByStatus = collect(OrderStatus::cases())->mapWithKeys(fn (OrderStatus $status) => [
            $status->value => (int) ($ordersByStatusCounts[$status->value] ?? 0),
        ])->all();

        $totalOrdersToday = array_sum($ordersByStatus);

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

        $stalePricesCount = Product::query()
            ->active()
            ->where(function ($query) use ($todayStart): void {
                $query->whereNull('price_updated_at')
                    ->orWhere('price_updated_at', '<', $todayStart);
            })
            ->count();

        $recentOrders = Order::query()
            ->with(['customer', 'rider', 'items', 'latestPayment'])
            ->latest('id')
            ->limit(10)
            ->get();

        return $this->success([
            'orders_by_status' => $ordersByStatus,
            'total_orders_today' => $totalOrdersToday,
            'delivered_count_today' => (int) ($deliveredStats->delivered_count ?? 0),
            'revenue_today' => (float) ($deliveredStats->revenue_total ?? 0),
            'cash_collected_today' => $cashCollectedToday,
            'bkash_verified_today' => $bkashVerifiedToday,
            'bkash_pending_today' => $bkashPendingToday,
            'pending_bkash_count' => (int) ($pendingBkashSummary->pending_count ?? 0),
            'pending_bkash_amount' => (float) ($pendingBkashSummary->pending_amount ?? 0),
            'riders_on_duty' => (int) ($riderStats->on_duty_count ?? 0),
            'total_active_riders' => (int) ($riderStats->total_riders ?? 0),
            'total_cash_held_by_riders' => $totalCashHeldByRiders,
            'stale_prices_count' => $stalePricesCount,
            'recent_orders' => OrderResource::collection($recentOrders)->resolve(),
        ]);
    }

    public function orders(Request $request): JsonResponse
    {
        $status = trim((string) $request->query('status', 'all'));
        $search = trim((string) $request->query('search', ''));

        $query = Order::query()
            ->with(['customer', 'rider', 'items', 'latestPayment'])
            ->latest('id');

        if ($status !== '' && $status !== 'all') {
            $statusEnum = OrderStatus::tryFrom($status);
            if ($statusEnum !== null) {
                $query->where('status', $statusEnum->value);
            }
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('code', 'like', $like)
                    ->orWhere('delivery_area', 'like', $like)
                    ->orWhere('delivery_address', 'like', $like)
                    ->orWhereHas('customer', function ($cq) use ($like): void {
                        $cq->where('name', 'like', $like)
                            ->orWhere('phone', 'like', $like);
                    });
            });
        }

        $orders = $query->limit(60)->get();

        $staleMinutes = (int) config('gasdelivery.tracking.stale_after_minutes', 5);
        $activeRiders = User::query()
            ->riders()
            ->active()
            ->withCount('activeOrders')
            ->orderByDesc('is_on_duty')
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'is_on_duty', 'last_lat', 'last_lng', 'last_location_at']);

        return $this->success([
            'orders' => OrderResource::collection($orders)->resolve(),
            'active_riders' => $activeRiders->map(fn (User $rider): array => [
                'id' => $rider->id,
                'name' => $rider->name,
                'phone' => $rider->phone,
                'is_on_duty' => (bool) $rider->is_on_duty,
                'active_orders_count' => (int) ($rider->active_orders_count ?? 0),
                'lat' => $rider->last_lat !== null ? (float) $rider->last_lat : null,
                'lng' => $rider->last_lng !== null ? (float) $rider->last_lng : null,
                'is_fresh' => $rider->last_location_at !== null
                    && $rider->last_location_at->greaterThanOrEqualTo(now()->subMinutes($staleMinutes)),
                'last_seen_human' => $rider->last_location_at?->diffForHumans() ?? 'No GPS ping yet',
            ])->values()->all(),
        ]);
    }

    public function assignOrder(Request $request, string $code, AssignRiderAction $action): JsonResponse
    {
        $validated = $request->validate([
            'rider_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $order = Order::query()->where('code', $code)->firstOrFail();
        $rider = User::query()->findOrFail((int) $validated['rider_id']);

        $updated = $action->execute($order, $rider);
        $updated->load(['customer', 'rider', 'items', 'latestPayment']);

        return $this->success(
            OrderResource::make($updated)->resolve(),
            "Order {$updated->code} assigned to {$rider->name}."
        );
    }

    public function cancelOrder(Request $request, string $code, CancelOrderAction $action): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:250'],
        ]);

        $order = Order::query()->where('code', $code)->firstOrFail();
        $updated = $action->execute($order, (string) $validated['reason']);
        $updated->load(['customer', 'rider', 'items', 'latestPayment']);

        return $this->success(
            OrderResource::make($updated)->resolve(),
            "Order {$updated->code} cancelled."
        );
    }

    public function riders(): JsonResponse
    {
        $riders = User::query()
            ->riders()
            ->active()
            ->withCount('activeOrders')
            ->withSum('unsettledCashPayments', 'amount')
            ->orderByDesc('is_on_duty')
            ->orderBy('name')
            ->get([
                'id', 'name', 'phone', 'email', 'is_on_duty', 'duty_started_at',
                'last_lat', 'last_lng', 'last_location_at',
            ]);

        return $this->success(
            $riders->map(fn (User $rider): array => [
                'id' => $rider->id,
                'name' => $rider->name,
                'phone' => $rider->phone,
                'email' => $rider->email,
                'is_on_duty' => (bool) $rider->is_on_duty,
                'is_fresh' => $rider->isLocationFresh(),
                'active_orders_count' => (int) ($rider->active_orders_count ?? 0),
                'cash_in_hand' => (float) ($rider->unsettled_cash_payments_sum_amount ?? 0),
                'lat' => $rider->last_lat,
                'lng' => $rider->last_lng,
                'last_location_at' => $rider->last_location_at?->toIso8601String(),
                'last_seen_human' => $rider->last_location_at?->diffForHumans() ?? 'No GPS ping yet',
            ])->values()->all()
        );
    }

    public function settleRiderCash(Request $request, User $rider, SettleRiderCashAction $action): JsonResponse
    {
        if (! $rider->isRider()) {
            throw BusinessRuleException::because('Only delivery man accounts can settle cash.');
        }

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:250'],
        ]);

        $settlement = $action->execute($rider, $request->user(), $validated['notes'] ?? null);

        return $this->success([
            'settlement_id' => $settlement->id,
            'rider_id' => $rider->id,
            'rider_name' => $rider->name,
            'amount' => (float) $settlement->amount,
            'payments_count' => (int) $settlement->payments_count,
            'settled_at' => $settlement->settled_at?->toIso8601String(),
        ], "Settled ".Money::format($settlement->amount)." from {$rider->name}.");
    }

    public function setRiderLocation(Request $request, User $rider): JsonResponse
    {
        if (! $rider->isRider()) {
            throw BusinessRuleException::because('Only delivery man accounts can have a map location set.');
        }

        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $lat = round((float) $validated['lat'], 6);
        $lng = round((float) $validated['lng'], 6);
        $now = now();

        DB::transaction(function () use ($rider, $lat, $lng, $now): void {
            $rider->update([
                'last_lat' => $lat,
                'last_lng' => $lng,
                'last_location_at' => $now,
            ]);

            RiderLocation::create([
                'rider_id' => $rider->id,
                'lat' => $lat,
                'lng' => $lng,
                'accuracy' => 0,
                'recorded_at' => $now,
            ]);
        });

        return $this->success([
            'id' => $rider->id,
            'name' => $rider->name,
            'lat' => $lat,
            'lng' => $lng,
            'is_fresh' => true,
            'last_location_at' => $now->toIso8601String(),
            'last_seen_human' => $now->diffForHumans(),
        ], "{$rider->name} location pinned on map.");
    }

    public function payments(Request $request): JsonResponse
    {
        $status = trim((string) $request->query('status', 'pending_verification'));

        $query = Payment::query()
            ->with(['order.customer', 'collector:id,name', 'verifier:id,name'])
            ->latest('id');

        if ($status === 'pending_verification') {
            $query->pendingBkash();
        } elseif ($status !== '' && $status !== 'all') {
            $enum = PaymentStatus::tryFrom($status);
            if ($enum !== null) {
                $query->where('status', $enum->value);
            }
        }

        $payments = $query->limit(60)->get();

        return $this->success(
            $payments->map(fn (Payment $payment): array => [
                'id' => $payment->id,
                'order_code' => $payment->order?->code,
                'customer_name' => $payment->order?->customer?->name,
                'customer_phone' => $payment->order?->customer?->phone,
                'collector_name' => $payment->collector?->name,
                'method' => $payment->method->value,
                'method_label' => $payment->method->label(),
                'status' => $payment->status->value,
                'status_label' => $payment->status->label(),
                'amount' => (float) $payment->amount,
                'bkash_trx_id' => $payment->bkash_trx_id,
                'bkash_sender_phone' => $payment->bkash_sender,
                'rejection_reason' => $payment->rejection_reason,
                'collected_at' => $payment->collected_at?->toIso8601String(),
                'verified_at' => $payment->verified_at?->toIso8601String(),
            ])->values()->all()
        );
    }

    public function verifyPayment(Request $request, Payment $payment, ReviewBkashPaymentAction $action): JsonResponse
    {
        $updated = $action->verify($payment, $request->user());

        return $this->success([
            'id' => $updated->id,
            'status' => $updated->status->value,
            'status_label' => $updated->status->label(),
        ], 'bKash payment verified.');
    }

    public function rejectPayment(Request $request, Payment $payment, ReviewBkashPaymentAction $action): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:250'],
        ]);

        $updated = $action->reject($payment, $request->user(), (string) $validated['reason']);

        return $this->success([
            'id' => $updated->id,
            'status' => $updated->status->value,
            'status_label' => $updated->status->label(),
            'rejection_reason' => $updated->rejection_reason,
        ], 'bKash payment rejected.');
    }

    public function prices(): JsonResponse
    {
        $products = Product::query()
            ->active()
            ->with('brand:id,name')
            ->ordered()
            ->get();

        return $this->success(
            $products->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'brand_name' => $product->brand?->name,
                'type' => $product->type->value,
                'type_label' => $product->type->label(),
                'size_kg' => $product->size_kg ? (float) $product->size_kg : null,
                'current_price' => (float) $product->current_price,
                'is_stale' => $product->isPriceStale(),
                'price_updated_at' => $product->price_updated_at?->toIso8601String(),
            ])->values()->all()
        );
    }

    public function updatePrices(Request $request, UpdateProductPricesAction $action): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.price' => ['required', 'numeric', 'gt:0'],
        ]);

        $priceMap = [];
        foreach ($validated['items'] as $row) {
            $priceMap[(int) $row['product_id']] = (float) $row['price'];
        }

        $updatedCount = $action->execute($priceMap, $request->user());

        return $this->success([
            'updated_count' => $updatedCount,
        ], $updatedCount > 0
            ? "Updated {$updatedCount} product price(s) for today."
            : 'All prices are already up to date.');
    }

    public function tracking(): JsonResponse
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

        return $this->success([
            'updated_at' => now()->toIso8601String(),
            'stale_after_minutes' => (int) config('gasdelivery.tracking.stale_after_minutes'),
            'riders' => $riders->map(function (User $rider): array {
                $currentOrder = $rider->activeOrders->first();

                return [
                    'id' => $rider->id,
                    'name' => $rider->name,
                    'phone' => $rider->phone,
                    'is_on_duty' => (bool) $rider->is_on_duty,
                    'is_fresh' => $rider->isLocationFresh(),
                    'lat' => $rider->last_lat,
                    'lng' => $rider->last_lng,
                    'last_location_at' => $rider->last_location_at?->toIso8601String(),
                    'last_seen_human' => $rider->last_location_at?->diffForHumans() ?? 'No GPS ping yet',
                    'active_orders_count' => $rider->activeOrders->count(),
                    'current_order_code' => $currentOrder?->code,
                    'current_order_area' => $currentOrder?->delivery_area,
                    'current_customer_name' => $currentOrder?->customer?->name,
                ];
            })->values()->all(),
            'orders' => $activeOrders->map(fn (Order $order): array => [
                'code' => $order->code,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'customer_name' => $order->customer?->name,
                'customer_phone' => $order->customer?->phone,
                'address' => $order->delivery_address,
                'area' => $order->delivery_area,
                'lat' => $order->delivery_lat,
                'lng' => $order->delivery_lng,
                'total' => (float) $order->total,
                'rider_name' => $order->rider?->name,
            ])->values()->all(),
        ]);
    }

    public function customers(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $query = Customer::query()
            ->with('user:id,email,google_id,auth_provider,google_avatar_url,fcm_token,last_login_at')
            ->withCount('orders')
            ->withSum('orders', 'total')
            ->latest('id');

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('area', 'like', $like)
                    ->orWhereHas('user', fn ($uq) => $uq->where('email', 'like', $like));
            });
        }

        $customers = $query->limit(60)->get();

        return $this->success(
            $customers->map(fn (Customer $customer): array => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'email' => $customer->user?->email,
                'area' => $customer->area,
                'address' => $customer->address,
                'orders_count' => (int) ($customer->orders_count ?? 0),
                'total_spent' => (float) ($customer->orders_sum_total ?? 0),
                'google_connected' => (bool) ($customer->user?->isGoogleAuthenticated() ?? false),
                'has_push_token' => (bool) ($customer->user?->hasPushToken() ?? false),
                'avatar_url' => $customer->user?->google_avatar_url,
                'last_login_at' => $customer->user?->last_login_at?->toIso8601String(),
            ])->values()->all()
        );
    }

    public function products(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $query = Product::query()
            ->with('brand:id,name')
            ->latest('id');

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhereHas('brand', fn ($bq) => $bq->where('name', 'like', $like));
            });
        }

        $products = $query->limit(100)->get();
        $brands = Brand::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return $this->success([
            'products' => $products->map(fn (Product $product): array => $this->serializeAdminProduct($product))->values()->all(),
            'brands' => $brands->map(fn (Brand $brand): array => [
                'id' => $brand->id,
                'name' => $brand->name,
            ])->values()->all(),
        ]);
    }

    public function storeProduct(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')],
            'type' => ['required', Rule::enum(ProductType::class)],
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:40'],
            'size_kg' => ['nullable', 'numeric', 'min:0.1', 'max:500'],
            'description' => ['nullable', 'string', 'max:255'],
            'image_data' => ['nullable', 'string', 'max:320000'], // <200KB base64 data URI
            'current_price' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $isAccessory = (string) $validated['type'] === ProductType::Accessory->value;
        $sizeKg = $isAccessory ? null : (isset($validated['size_kg']) ? (float) $validated['size_kg'] : null);
        $brandId = $validated['brand_id'] ?? null;
        $brandName = $brandId ? Brand::query()->whereKey($brandId)->value('name') : null;
        $rawSku = strtoupper(trim((string) ($validated['sku'] ?? '')));
        $sku = $rawSku !== ''
            ? $rawSku
            : Product::generateUniqueSku((string) $validated['name'], $sizeKg, null, $brandName);

        if ($rawSku !== '' && Product::query()->where('sku', $sku)->exists()) {
            return $this->error('This SKU already exists. Please use another SKU.', 422, ['sku' => ['This SKU is already taken.']]);
        }

        $imagePath = $this->resolveProductImageData($validated['image_data'] ?? null);

        $product = DB::transaction(function () use ($validated, $request, $sku, $sizeKg, $imagePath): Product {
            $product = Product::create([
                'brand_id' => $validated['brand_id'] ?? null,
                'type' => $validated['type'],
                'name' => trim((string) $validated['name']),
                'sku' => $sku,
                'size_kg' => $sizeKg,
                'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                    ? trim((string) $validated['description'])
                    : null,
                'image_path' => $imagePath,
                'current_price' => round((float) $validated['current_price'], 2),
                'price_updated_at' => now(),
                'sort_order' => Product::nextSortOrder(),
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            ProductPrice::create([
                'product_id' => $product->id,
                'price' => $product->current_price,
                'previous_price' => null,
                'effective_date' => now()->toDateString(),
                'set_by' => $request->user()->id,
            ]);

            return $product;
        });

        Cache::forget(CacheKeys::activeProducts());
        $product->load('brand:id,name');

        return $this->success(
            $this->serializeAdminProduct($product),
            "Product {$product->name} created.",
            201
        );
    }

    public function updateProduct(Request $request, Product $product, UpdateProductPricesAction $updatePrices): JsonResponse
    {
        $validated = $request->validate([
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')],
            'type' => ['required', Rule::enum(ProductType::class)],
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:40', Rule::unique('products', 'sku')->ignore($product->id)],
            'size_kg' => ['nullable', 'numeric', 'min:0.1', 'max:500'],
            'description' => ['nullable', 'string', 'max:255'],
            'image_data' => ['nullable', 'string', 'max:320000'], // <200KB base64 data URI
            'current_price' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $newPrice = round((float) $validated['current_price'], 2);
        $isAccessory = (string) $validated['type'] === ProductType::Accessory->value;
        $sizeKg = $isAccessory ? null : (isset($validated['size_kg']) ? (float) $validated['size_kg'] : null);
        $brandId = $validated['brand_id'] ?? null;
        $trimmedName = trim((string) $validated['name']);
        $rawSku = strtoupper(trim((string) ($validated['sku'] ?? '')));

        $nameChanged = $trimmedName !== trim((string) $product->name);
        $weightChanged = (float) ($sizeKg ?? 0) !== (float) ($product->size_kg ?? 0);
        $brandChanged = (int) ($brandId ?? 0) !== (int) ($product->brand_id ?? 0);

        if ($rawSku !== '') {
            $sku = $rawSku;
        } elseif ($nameChanged || $weightChanged || $brandChanged || blank($product->sku)) {
            $brandName = $brandId ? Brand::query()->whereKey($brandId)->value('name') : null;
            $sku = Product::generateUniqueSku($trimmedName, $sizeKg, $product->id, $brandName);
        } else {
            $sku = $product->sku;
        }

        $newImagePath = $this->resolveProductImageData($validated['image_data'] ?? null);

        $product->update([
            'brand_id' => $brandId,
            'type' => $validated['type'],
            'name' => $trimmedName,
            'sku' => $sku,
            'size_kg' => $sizeKg,
            'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                ? trim((string) $validated['description'])
                : null,
            'image_path' => $newImagePath ?? $product->image_path,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $product->is_active,
        ]);

        if (round((float) $product->current_price, 2) !== $newPrice) {
            $updatePrices->execute([$product->id => $newPrice], $request->user());
            $product->refresh();
        }

        Cache::forget(CacheKeys::activeProducts());
        $product->load('brand:id,name');

        return $this->success(
            $this->serializeAdminProduct($product),
            "Product {$product->name} updated."
        );
    }

    public function toggleProduct(Product $product): JsonResponse
    {
        $product->update(['is_active' => ! $product->is_active]);
        Cache::forget(CacheKeys::activeProducts());
        $product->load('brand:id,name');

        return $this->success(
            $this->serializeAdminProduct($product),
            $product->is_active ? "{$product->name} activated." : "{$product->name} deactivated."
        );
    }

    private function serializeAdminProduct(Product $product): array
    {
        return [
            'id' => $product->id,
            'brand_id' => $product->brand_id,
            'brand_name' => $product->brand?->name,
            'name' => $product->name,
            'sku' => $product->sku,
            'type' => $product->type->value,
            'type_label' => $product->type->label(),
            'size_kg' => $product->size_kg ? (float) $product->size_kg : null,
            'description' => $product->description,
            'image_url' => $product->imageUrl(),
            'current_price' => (float) $product->current_price,
            'is_active' => (bool) $product->is_active,
            'is_stale' => $product->isPriceStale(),
        ];
    }

    private function resolveProductImageData(?string $imageData): ?string
    {
        $data = trim((string) ($imageData ?? ''));
        if ($data === '') {
            return null;
        }

        if (! preg_match('#^data:image/(jpeg|jpg|png|webp);base64,([A-Za-z0-9+/=]+)$#', $data, $matches)) {
            throw BusinessRuleException::because('Invalid product image format. Use JPEG, PNG, or WebP.');
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) > (200 * 1024)) {
            throw BusinessRuleException::because('Product image must be under 200 KB.');
        }

        return $data;
    }
}
