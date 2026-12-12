<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Core\Http\Concerns\ApiResponses;
use App\Models\User;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Http\Requests\UnifiedLoginRequest;
use App\Modules\Customer\Http\Resources\CustomerProfileResource;
use App\Modules\Rider\Http\Resources\RiderProfileResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Single Email + Password sign-in endpoint for both Customers and Delivery Riders.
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

        $user = User::query()->where('email', $email)->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email or password is incorrect.',
            ]);
        }

        if ($user->canAccessDashboard()) {
            throw ValidationException::withMessages([
                'email' => 'Admin and Manager accounts sign in on the web dashboard.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => 'Your account has been deactivated. Please contact support.',
            ]);
        }

        $ability = $user->role->value;
        $user->tokens()->where('name', $deviceName)->delete();
        $token = $user->createToken($deviceName, [$ability], now()->addMinutes((int) config('sanctum.expiration')));
        $user->forceFill(['last_login_at' => now()])->save();

        $lat = $request->validated('lat');
        $lng = $request->validated('lng');
        $address = $request->validated('address');
        $area = $request->validated('area');

        if ($user->isRider()) {
            if ($lat !== null && $lng !== null) {
                $user->update([
                    'last_lat' => $lat,
                    'last_lng' => $lng,
                    'last_location_at' => now(),
                ]);
            }

            return $this->success([
                'role' => UserRole::Rider->value,
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
                'rider' => RiderProfileResource::make($user),
                'customer' => null,
            ], 'Welcome back, '.$user->name.'!');
        }

        $user->load('customerProfile');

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
            $user->customerProfile->update($profileUpdates);
        }

        return $this->success([
            'role' => UserRole::Customer->value,
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'rider' => null,
            'customer' => CustomerProfileResource::make($user),
        ], 'Welcome back, '.$user->name.'!');
    }
}
