<?php

namespace App\Models;

use App\Modules\Auth\Enums\Permission;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Customer\Models\Customer;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Payment\Enums\PaymentMethod;
use App\Modules\Payment\Models\Payment;
use App\Modules\Rider\Models\CashSettlement;
use App\Modules\Tracking\Models\RiderLocation;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name', 'email', 'phone', 'google_id', 'auth_provider', 'google_avatar_url',
    'fcm_token', 'fcm_token_updated_at', 'last_login_at',
    'password', 'role', 'permissions', 'is_active',
    'is_on_duty', 'duty_started_at', 'last_lat', 'last_lng', 'last_location_at',
])]
#[Hidden(['password', 'remember_token', 'google_id', 'fcm_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /** Mirror DB defaults so freshly created models are complete (strict mode safe). */
    protected $attributes = [
        'role' => 'rider',
        'permissions' => null,
        'google_id' => null,
        'auth_provider' => 'email',
        'google_avatar_url' => null,
        'fcm_token' => null,
        'fcm_token_updated_at' => null,
        'last_login_at' => null,
        'email_verified_at' => null,
        'is_active' => true,
        'is_on_duty' => false,
        'duty_started_at' => null,
        'last_lat' => null,
        'last_lng' => null,
        'last_location_at' => null,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'fcm_token_updated_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'permissions' => 'array',
            'is_active' => 'boolean',
            'is_on_duty' => 'boolean',
            'duty_started_at' => 'datetime',
            'last_lat' => 'float',
            'last_lng' => 'float',
            'last_location_at' => 'datetime',
        ];
    }

    // ---- Roles -------------------------------------------------------------

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isManager(): bool
    {
        return $this->role === UserRole::Manager;
    }

    public function isRider(): bool
    {
        return $this->role === UserRole::Rider;
    }

    public function isCustomer(): bool
    {
        return $this->role === UserRole::Customer;
    }

    public function isGoogleAuthenticated(): bool
    {
        return filled($this->google_id) || $this->auth_provider === 'google';
    }

    public function hasPushToken(): bool
    {
        return filled($this->fcm_token);
    }

    public function authProviderLabel(): string
    {
        return $this->isGoogleAuthenticated()
            ? 'গুগল লগইন (Google Auth)'
            : 'ইমেইল ও পাসওয়ার্ড (Email)';
    }

    /** Public cache-busted HTTP URL for uploaded data-URI avatars or external Google avatars. */
    public function avatarUrl(): ?string
    {
        $raw = $this->google_avatar_url;
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        if (str_starts_with($raw, 'data:')) {
            return route('media.user.avatar', [
                'user' => $this->id,
                'v' => $this->updated_at?->timestamp ?? 1,
            ]);
        }

        return $raw;
    }

    public function canAccessDashboard(): bool
    {
        return $this->role->canAccessDashboard();
    }

    /**
     * Effective permission keys for this user (sanitized against role boundaries).
     *
     * @return list<string>
     */
    public function effectivePermissions(): array
    {
        if ($this->permissions === null) {
            return Permission::defaultsForRole($this->role);
        }

        return Permission::sanitizeForRole($this->role, $this->permissions);
    }

    public function hasCustomPermissions(): bool
    {
        if ($this->permissions === null) {
            return false;
        }

        $effective = $this->effectivePermissions();
        $defaults = Permission::defaultsForRole($this->role);
        sort($effective);
        sort($defaults);

        return $effective !== $defaults;
    }

    public function hasPermission(Permission|string $permission): bool
    {
        $enum = $permission instanceof Permission ? $permission : Permission::tryFrom($permission);
        if ($enum === null) {
            return false;
        }

        // Strict boundary: only Admin can ever manage employee accounts or permissions
        if ($enum->isAdminOnly() && ! $this->isAdmin()) {
            return false;
        }

        // Strict boundary: Riders & Customers can never hold dashboard permissions
        if ($enum->isDashboardPermission() && ! $this->canAccessDashboard()) {
            return false;
        }

        return in_array($enum->value, $this->effectivePermissions(), true);
    }

    /**
     * @param  array<int, Permission|string>  $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * First dashboard route the signed-in Admin/Manager is permitted to open.
     */
    public function firstPermittedDashboardRoute(): string
    {
        $candidates = [
            [Permission::DashboardView, 'admin.dashboard'],
            [Permission::OrdersView, 'admin.orders.index'],
            [Permission::TrackingView, 'admin.tracking.index'],
            [Permission::RidersView, 'admin.riders.index'],
            [Permission::PricesManage, 'admin.prices.index'],
            [Permission::ProductsManage, 'admin.products.index'],
            [Permission::BrandsManage, 'admin.brands.index'],
            [Permission::CategoriesManage, 'admin.categories.index'],
            [Permission::BannersManage, 'admin.banners.index'],
            [Permission::PaymentsView, 'admin.payments.index'],
            [Permission::CustomersView, 'admin.customers.index'],
            [Permission::EmployeesManage, 'admin.employees.index'],
        ];

        foreach ($candidates as [$permission, $routeName]) {
            if ($this->hasPermission($permission)) {
                return $routeName;
            }
        }

        return 'admin.dashboard';
    }

    public function scopeManagers(Builder $query): Builder
    {
        return $query->where('role', UserRole::Manager->value);
    }

    public function scopeRiders(Builder $query): Builder
    {
        return $query->where('role', UserRole::Rider->value);
    }

    public function scopeCustomers(Builder $query): Builder
    {
        return $query->where('role', UserRole::Customer->value);
    }

    public function customerProfile(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // ---- Relations (rider) ---------------------------------------------------

    public function riderOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'rider_id');
    }

    public function activeOrders(): HasMany
    {
        return $this->riderOrders()->whereIn('status', OrderStatus::active());
    }

    public function collectedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'collected_by');
    }

    public function unsettledCashPayments(): HasMany
    {
        return $this->collectedPayments()
            ->where('method', PaymentMethod::Cash->value)
            ->whereNull('cash_settlement_id');
    }

    public function cashSettlements(): HasMany
    {
        return $this->hasMany(CashSettlement::class, 'rider_id');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(RiderLocation::class, 'rider_id');
    }

    // ---- Derived values ------------------------------------------------------

    /** Cash the rider is currently holding (collected but not yet handed over). */
    public function cashInHand(): float
    {
        return (float) $this->unsettledCashPayments()->sum('amount');
    }

    public function isLocationFresh(): bool
    {
        return $this->last_location_at !== null
            && $this->last_location_at->gt(now()->subMinutes(config('gasdelivery.tracking.stale_after_minutes')));
    }
}
