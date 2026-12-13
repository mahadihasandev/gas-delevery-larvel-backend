<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Core\Http\Concerns\ApiResponses;
use App\Models\User;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Http\Requests\UnifiedLoginRequest;
use App\Modules\Auth\Http\Resources\AdminProfileResource;
use App\Modules\Customer\Http\Resources\CustomerProfileResource;
use App\Modules\Rider\Http\Resources\RiderProfileResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Single Email + Password sign-in endpoint for Customers, Delivery Riders, Admins, and Managers.
 * Automatically detects the account role so the mobile app opens the right experience.
 */
class UnifiedAuthController extends Controller
{
    use ApiResponses;

    public function login(UnifiedLoginRequest $request): JsonResponse
    {
        $email = (string) $request->validated('email');
        $password = (string) $request->validated('password');
        $deviceName = (string) $request->validated('device_name');

        $user = User::query()->with('customerProfile')->where('email', $email)->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email or password is incorrect.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => 'Your account has been deactivated. Please contact support.',
            ]);
        }

        $ability = $user->role->value;
        $token = $user->createToken($deviceName, [$ability], now()->addMinutes((int) config('sanctum.expiration')));
        $newTokenId = $token->accessToken->getKey();

        $lat = $request->validated('lat');
        $lng = $request->validated('lng');
        $address = $request->validated('address');
        $area = $request->validated('area');

        // Run non-critical housekeeping (pruning older device tokens & last_login_at) after response flushes
        defer(static function () use ($user, $deviceName, $newTokenId, $lat, $lng): void {
            $user->tokens()
                ->where('name', $deviceName)
                ->where('id', '!=', $newTokenId)
                ->delete();

            $updates = ['last_login_at' => now()];
            if ($user->isRider() && $lat !== null && $lng !== null) {
                $updates['last_lat'] = $lat;
                $updates['last_lng'] = $lng;
                $updates['last_location_at'] = now();
            }
            $user->forceFill($updates)->saveQuietly();
        });

        if ($user->canAccessDashboard()) {
            return $this->success([
                'role' => $user->role->value,
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
                'rider' => null,
                'customer' => null,
                'admin' => AdminProfileResource::make($user),
            ], 'Welcome back, '.$user->name.'!');
        }

        if ($user->isRider()) {
            if ($lat !== null && $lng !== null) {
                $user->last_lat = $lat;
                $user->last_lng = $lng;
                $user->last_location_at = now();
            }

            return $this->success([
                'role' => UserRole::Rider->value,
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
                'rider' => RiderProfileResource::make($user),
                'customer' => null,
                'admin' => null,
            ], 'Welcome back, '.$user->name.'!');
        }

        if ($lat !== null && $lng !== null && $user->customerProfile !== null) {
            $profileUpdates = [
                'lat' => $lat,
                'lng' => $lng,
            ];
            if (! empty($address)) {
                $profileUpdates['address'] = $address;
            }
            if (! empty($area)) {
                $profileUpdates['area'] = $area;
            }
            $user->customerProfile->fill($profileUpdates);
            defer(static fn () => $user->customerProfile->saveQuietly());
        }

        return $this->success([
            'role' => UserRole::Customer->value,
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'rider' => null,
            'customer' => CustomerProfileResource::make($user),
            'admin' => null,
        ], 'Welcome back, '.$user->name.'!');
    }
}
