<?php

namespace App\Modules\Auth\Enums;

/**
 * Granular permissions managed by Admins from the dashboard Permission Manager.
 *
 * Security invariants:
 * - `employees.manage` is strictly Admin-only and can NEVER be held by Managers, Riders, or Customers.
 * - Dashboard permissions only apply to Admin and Manager accounts.
 * - Delivery app permissions apply to Delivery Boy (Rider) accounts.
 */
enum Permission: string
{
    // Dashboard & Orders
    case DashboardView = 'dashboard.view';
    case OrdersView = 'orders.view';
    case OrdersCreate = 'orders.create';
    case OrdersAssign = 'orders.assign';
    case OrdersCancel = 'orders.cancel';

    // Live Tracking & Riders
    case TrackingView = 'tracking.view';
    case RidersView = 'riders.view';
    case RidersSettleCash = 'riders.settle_cash';

    // Catalog, Pricing & App Content
    case PricesManage = 'prices.manage';
    case ProductsManage = 'products.manage';
    case BrandsManage = 'brands.manage';
    case CategoriesManage = 'categories.manage';
    case BannersManage = 'banners.manage';

    // Payments & Customers
    case PaymentsView = 'payments.view';
    case PaymentsVerify = 'payments.verify';
    case CustomersView = 'customers.view';
    case CustomersEdit = 'customers.edit';

    // Delivery Boy Mobile Actions
    case DeliveryAccept = 'delivery.accept';
    case DeliveryComplete = 'delivery.complete';

    // Admin-Only Account & Permission Control
    case EmployeesManage = 'employees.manage';

    public function label(): string
    {
        return match ($this) {
            self::DashboardView => 'View Dashboard Overview',
            self::OrdersView => 'View Orders',
            self::OrdersCreate => 'Create Phone Orders',
            self::OrdersAssign => 'Assign Delivery Boys',
            self::OrdersCancel => 'Cancel Orders',
            self::TrackingView => 'View Live GPS Map',
            self::RidersView => 'View Delivery Boys & Cash',
            self::RidersSettleCash => 'Settle Rider Cash Handovers',
            self::PricesManage => 'Update Daily LPG Prices',
            self::ProductsManage => 'Manage Products',
            self::BrandsManage => 'Manage Gas Brands',
            self::CategoriesManage => 'Manage App Categories',
            self::BannersManage => 'Manage Home Banners',
            self::PaymentsView => 'View Payments Ledger',
            self::PaymentsVerify => 'Verify / Reject bKash Payments',
            self::CustomersView => 'View Customers',
            self::CustomersEdit => 'Edit Customer Profiles',
            self::DeliveryAccept => 'Accept & Start Deliveries',
            self::DeliveryComplete => 'Confirm Delivery & Collect Payment',
            self::EmployeesManage => 'Manage Employees & Permissions',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::DashboardView => 'Access the main KPI overview page.',
            self::OrdersView => 'Browse all orders, order items, and status timelines.',
            self::OrdersCreate => 'Create new phone-in / walk-in gas orders.',
            self::OrdersAssign => 'Assign or reassign a delivery boy to pending orders.',
            self::OrdersCancel => 'Cancel unfulfilled orders with a reason.',
            self::TrackingView => 'Open the real-time Dhaka rider map and live trails.',
            self::RidersView => 'View delivery boy duty status, active orders, and cash held.',
            self::RidersSettleCash => 'Record cash handover settlements from delivery boys.',
            self::PricesManage => 'Change daily cylinder refill and package prices.',
            self::ProductsManage => 'Add, edit, or toggle catalog products.',
            self::BrandsManage => 'Create, edit, toggle, or delete LPG brands.',
            self::CategoriesManage => 'Create, edit, or delete app categories and refill accordions.',
            self::BannersManage => 'Upload, edit, or delete home carousel banners.',
            self::PaymentsView => 'View the bKash verification queue and payment history.',
            self::PaymentsVerify => 'Approve or reject customer bKash TrxID submissions.',
            self::CustomersView => 'View customer directory and order history.',
            self::CustomersEdit => 'Edit customer addresses, areas, and contact notes.',
            self::DeliveryAccept => 'Allow delivery boy to accept and start assigned orders in the app.',
            self::DeliveryComplete => 'Allow delivery boy to confirm delivery and log cash/bKash in the app.',
            self::EmployeesManage => 'Create, edit, delete employee accounts and control permissions (Admin only).',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::DashboardView, self::OrdersView, self::OrdersCreate, self::OrdersAssign, self::OrdersCancel => 'Orders & Dispatch',
            self::TrackingView, self::RidersView, self::RidersSettleCash => 'Live Tracking & Riders',
            self::PricesManage, self::ProductsManage, self::BrandsManage, self::CategoriesManage, self::BannersManage => 'Catalog, Pricing & App Content',
            self::PaymentsView, self::PaymentsVerify, self::CustomersView, self::CustomersEdit => 'Payments & Customers',
            self::DeliveryAccept, self::DeliveryComplete => 'Delivery Boy Mobile App',
            self::EmployeesManage => 'Administration (Admin Only)',
        };
    }

    public function isAdminOnly(): bool
    {
        return $this === self::EmployeesManage;
    }

    public function isDashboardPermission(): bool
    {
        return ! in_array($this, [self::DeliveryAccept, self::DeliveryComplete], true);
    }

    public function isDeliveryPermission(): bool
    {
        return in_array($this, [self::DeliveryAccept, self::DeliveryComplete], true);
    }

    /**
     * All valid permission string values.
     *
     * @return list<string>
     */
    public static function allValues(): array
    {
        return array_map(static fn (self $p) => $p->value, self::cases());
    }

    /**
     * Default permissions when an account has no custom override (`permissions === null`).
     *
     * @return list<string>
     */
    public static function defaultsForRole(UserRole $role): array
    {
        return match ($role) {
            UserRole::Admin => self::allValues(),
            UserRole::Manager => [
                self::DashboardView->value,
                self::OrdersView->value,
                self::OrdersCreate->value,
                self::OrdersAssign->value,
                self::OrdersCancel->value,
                self::TrackingView->value,
                self::RidersView->value,
                self::PaymentsView->value,
                self::CustomersView->value,
            ],
            UserRole::Rider => [
                self::DeliveryAccept->value,
                self::DeliveryComplete->value,
            ],
            UserRole::Customer => [],
        };
    }

    /**
     * Permissions that are structurally allowed to be assigned to a given role.
     *
     * @return list<string>
     */
    public static function allowedForRole(UserRole $role): array
    {
        return match ($role) {
            UserRole::Admin => self::allValues(),
            UserRole::Manager => array_values(array_map(
                static fn (self $p) => $p->value,
                array_filter(self::cases(), static fn (self $p) => $p->isDashboardPermission() && ! $p->isAdminOnly())
            )),
            UserRole::Rider => [
                self::DeliveryAccept->value,
                self::DeliveryComplete->value,
            ],
            UserRole::Customer => [],
        };
    }

    /**
     * Sanitize an incoming list of permission strings for a specific role.
     *
     * @param  array<int, mixed>  $permissions
     * @return list<string>
     */
    public static function sanitizeForRole(UserRole $role, array $permissions): array
    {
        $allowed = self::allowedForRole($role);
        $clean = [];

        foreach ($permissions as $item) {
            if (is_string($item) && in_array($item, $allowed, true) && ! in_array($item, $clean, true)) {
                $clean[] = $item;
            }
        }

        return $clean;
    }

    /**
     * Permissions grouped by section for the Blade Permission Manager UI.
     *
     * @return array<string, list<self>>
     */
    public static function grouped(): array
    {
        $groups = [];

        foreach (self::cases() as $permission) {
            $groups[$permission->group()][] = $permission;
        }

        return $groups;
    }

    /**
     * Role-to-default-permissions map for Alpine.js interactive UI.
     *
     * @return array<string, list<string>>
     */
    public static function defaultsByRoleMap(): array
    {
        $map = [];
        foreach (UserRole::cases() as $role) {
            $map[$role->value] = self::defaultsForRole($role);
        }

        return $map;
    }

    /**
     * Role-to-allowed-permissions map for Alpine.js interactive UI.
     *
     * @return array<string, list<string>>
     */
    public static function allowedByRoleMap(): array
    {
        $map = [];
        foreach (UserRole::cases() as $role) {
            $map[$role->value] = self::allowedForRole($role);
        }

        return $map;
    }
}
