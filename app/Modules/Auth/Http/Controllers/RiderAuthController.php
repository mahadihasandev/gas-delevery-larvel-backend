<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Core\Http\Concerns\ApiResponses;
use App\Models\User;
use App\Modules\Auth\Http\Requests\RiderLoginRequest;
use App\Modules\Rider\Http\Resources\RiderProfileResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class RiderAuthController extends Controller
{
    use ApiResponses;

    public function login(RiderLoginRequest $request): JsonResponse
    {
        $rider = User::query()->riders()->where('phone', $request->validated('phone'))->first();

        // Same generic message for unknown phone and wrong password (no account enumeration)
        if ($rider === null || ! Hash::check($request->validated('password'), $rider->password)) {
            throw ValidationException::withMessages([
                'phone' => 'Phone number or password is incorrect.',
            ]);
        }

        if (! $rider->is_active) {
            throw ValidationException::withMessages([
                'phone' => 'Your account has been deactivated. Please contact the owner.',
            ]);
        }

        $deviceName = $request->validated('device_name');

        // One token per device: logging in again on the same phone replaces the old token
        $rider->tokens()->where('name', $deviceName)->delete();
        $token = $rider->createToken($deviceName, ['rider'], now()->addMinutes((int) config('sanctum.expiration')));
        $rider->forceFill(['last_login_at' => now()])->save();

        return $this->success([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'rider' => RiderProfileResource::make($rider),
        ], 'Welcome back, '.$rider->name.'!');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->success(message: 'Logged out.');
    }
}
