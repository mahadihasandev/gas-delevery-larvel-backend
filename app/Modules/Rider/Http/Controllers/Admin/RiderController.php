<?php

namespace App\Modules\Rider\Http\Controllers\Admin;

use App\Core\Support\Money;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Rider\Actions\GetRiderDailySummaryAction;
use App\Modules\Rider\Actions\SettleRiderCashAction;
use App\Modules\Rider\Http\Requests\Admin\ResetRiderPasswordRequest;
use App\Modules\Rider\Http\Requests\Admin\SettleRiderCashRequest;
use App\Modules\Rider\Http\Requests\Admin\StoreRiderRequest;
use App\Modules\Rider\Http\Requests\Admin\UpdateRiderRequest;
use App\Modules\Rider\Models\CashSettlement;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RiderController extends Controller
{
    public function index(): View
    {
        $riders = User::query()
            ->riders()
            ->withCount([
                'activeOrders',
                'riderOrders as today_deliveries_count' => fn ($query) => $query->deliveredToday(),
            ])
            ->withSum('unsettledCashPayments as cash_in_hand_sum', 'amount')
            ->orderByDesc('is_active')
            ->orderByDesc('is_on_duty')
            ->orderBy('name')
            ->get();

        $settlements = CashSettlement::query()
            ->with(['rider:id,name,phone', 'settler:id,name'])
            ->latest('settled_at')
            ->paginate(15);

        return view('admin.riders.index', [
            'riders' => $riders,
            'settlements' => $settlements,
            'totalCashHeld' => (float) $riders->sum('cash_in_hand_sum'),
        ]);
    }

    public function create(): View
    {
        return view('admin.riders.create');
    }

    public function store(StoreRiderRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $rider = User::create([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'],
            'password' => $data['password'],
            'role' => UserRole::Rider,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.riders.show', $rider)
            ->with('success', "Rider {$rider->name} created.");
    }

    public function show(User $rider, GetRiderDailySummaryAction $summaryAction): View
    {
        $this->ensureRider($rider);

        $summary = $summaryAction->execute($rider);
        $activeOrders = $rider->activeOrders()
            ->with('customer:id,name,phone,area')
            ->latest('id')
            ->get();

        $recentDelivered = $rider->riderOrders()
            ->with('customer:id,name,phone,area')
            ->where('status', 'delivered')
            ->latest('delivered_at')
            ->limit(10)
            ->get();

        $settlements = $rider->cashSettlements()
            ->with('settler:id,name')
            ->latest('settled_at')
            ->paginate(10);

        return view('admin.riders.show', [
            'rider' => $rider,
            'summary' => $summary,
            'activeOrders' => $activeOrders,
            'recentDelivered' => $recentDelivered,
            'settlements' => $settlements,
        ]);
    }

    public function edit(User $rider): View
    {
        $this->ensureRider($rider);

        return view('admin.riders.edit', ['rider' => $rider]);
    }

    public function update(UpdateRiderRequest $request, User $rider): RedirectResponse
    {
        $this->ensureRider($rider);

        $data = $request->validated();
        $isActive = $request->boolean('is_active');

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'] ?? $rider->email,
            'phone' => $data['phone'],
            'is_active' => $isActive,
        ];

        if (! $isActive) {
            $payload['is_on_duty'] = false;
            $payload['duty_started_at'] = null;
        }

        $rider->update($payload);

        if (! $isActive) {
            $rider->tokens()->delete();
        }

        return redirect()
            ->route('admin.riders.show', $rider)
            ->with('success', "Rider {$rider->name} updated.");
    }

    public function resetPassword(ResetRiderPasswordRequest $request, User $rider): RedirectResponse
    {
        $this->ensureRider($rider);

        $rider->update(['password' => $request->validated('password')]);
        $rider->tokens()->delete();

        return back()->with('success', "Password updated for {$rider->name}. Existing mobile tokens were revoked.");
    }

    public function toggleActive(User $rider): RedirectResponse
    {
        $this->ensureRider($rider);

        if ($rider->is_active) {
            $rider->update([
                'is_active' => false,
                'is_on_duty' => false,
                'duty_started_at' => null,
            ]);
            $rider->tokens()->delete();

            return back()->with('success', "{$rider->name} deactivated and all mobile app tokens revoked.");
        }

        $rider->update(['is_active' => true]);

        return back()->with('success', "{$rider->name} reactivated.");
    }

    public function settleCash(SettleRiderCashRequest $request, User $rider, SettleRiderCashAction $action): RedirectResponse
    {
        $this->ensureRider($rider);

        $settlement = $action->execute($rider, $request->user(), $request->validated('notes'));

        return back()->with(
            'success',
            'Settled '.Money::format($settlement->amount)." from {$rider->name} ({$settlement->payments_count} cash payments)."
        );
    }

    private function ensureRider(User $rider): void
    {
        if (! $rider->isRider()) {
            abort(404);
        }
    }
}
