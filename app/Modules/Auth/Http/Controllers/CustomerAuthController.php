<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Core\Http\Concerns\ApiResponses;
use App\Models\User;
use App\Modules\Auth\Contracts\GoogleIdTokenVerifier;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Http\Requests\CustomerLoginRequest;
use App\Modules\Auth\Http\Requests\CustomerRegisterRequest;
use App\Modules\Auth\Http\Requests\GoogleAuthRequest;
use App\Modules\Customer\Http\Resources\CustomerProfileResource;
use App\Modules\Customer\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerAuthController extends Controller
{
    use ApiResponses;

    public function register(CustomerRegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        [$user, $customer] = DB::transaction(function () use ($data): array {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'auth_provider' => 'email',
                'last_login_at' => now(),
                'password' => $data['password'],
                'role' => UserRole::Customer,
            ]);

            $existingCustomer = Customer::where('phone', $data['phone'])->first();
            if ($existingCustomer !== null && $existingCustomer->user_id === null) {
                $existingCustomer->update([
                    'user_id' => $user->id,
                    'name' => $data['name'],
                    'address' => ($data['address'] ?? null) ?: $existingCustomer->address,
                    'area' => ($data['area'] ?? null) ?: $existingCustomer->area,
                    'landmark' => ($data['landmark'] ?? null) ?: $existingCustomer->landmark,
                    'lat' => $data['lat'] ?? $existingCustomer->lat,
                    'lng' => $data['lng'] ?? $existingCustomer->lng,
                ]);
                $customer = $existingCustomer;
            } elseif ($existingCustomer === null) {
                $customer = Customer::create([
                    'user_id' => $user->id,
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'address' => $data['address'] ?? '',
                    'area' => $data['area'] ?? null,
                    'landmark' => $data['landmark'] ?? null,
                    'lat' => $data['lat'] ?? null,
                    'lng' => $data['lng'] ?? null,
                ]);
            } else {
                $customer = $existingCustomer;
            }

            return [$user, $customer];
        });

        // Attach already-created profile to avoid an extra SELECT query
        $user->setRelation('customerProfile', $customer);

        // Send verification email right after the HTTP response flushes so registration feels instant
        defer(static fn () => $user->sendEmailVerificationNotification());

        return $this->issueTokenResponse(
            $user,
            $data['device_name'],
            'Account created! You can now order and track deliveries live.',
            201,
            pruneExistingTokens: false
        );
    }

    public function login(CustomerLoginRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::query()->customers()->with('customerProfile')->where('email', $data['email'])->first();

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email or password is incorrect.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => 'Your account has been deactivated. Please contact support.',
            ]);
        }

        defer(static fn () => $user->forceFill(['last_login_at' => now()])->saveQuietly());

        return $this->issueTokenResponse($user, $data['device_name'], 'Welcome back, '.$user->name.'!');
    }

    public function google(GoogleAuthRequest $request, GoogleIdTokenVerifier $verifier): JsonResponse
    {
        $data = $request->validated();
        $claims = $verifier->verify($data['id_token']);

        $user = User::query()
            ->with('customerProfile')
            ->where('google_id', $claims['sub'])
            ->orWhere('email', $claims['email'])
            ->first();

        if ($user !== null) {
            if (! $user->isCustomer()) {
                throw ValidationException::withMessages([
                    'id_token' => 'This email belongs to a staff account. Use the staff login instead.',
                ]);
            }

            if (! $user->is_active) {
                throw ValidationException::withMessages([
                    'id_token' => 'Your account has been deactivated.',
                ]);
            }

            $updates = [
                'auth_provider' => 'google',
                'last_login_at' => now(),
            ];
            if ($user->google_id === null) {
                $updates['google_id'] = $claims['sub'];
            }
            if (! empty($claims['picture']) && $user->google_avatar_url !== $claims['picture']) {
                $updates['google_avatar_url'] = $claims['picture'];
            }
            if (! $user->hasVerifiedEmail()) {
                $updates['email_verified_at'] = now();
            }
            $user->forceFill($updates);
            defer(static fn () => $user->saveQuietly());
        } else {
            $user = new User([
                'name' => $claims['name'] ?: Str::before($claims['email'], '@'),
                'email' => $claims['email'],
                'phone' => $data['phone'] ?? null,
                'google_id' => $claims['sub'],
                'auth_provider' => 'google',
                'google_avatar_url' => $claims['picture'] ?? null,
                'last_login_at' => now(),
                'password' => Str::random(32),
                'role' => UserRole::Customer,
            ]);
            $user->email_verified_at = now();
            $user->save();

            $customer = null;
            if (! empty($data['phone'])) {
                $customer = Customer::updateOrCreate(
                    ['phone' => $data['phone']],
                    ['user_id' => $user->id, 'name' => $user->name, 'address' => '']
                );
            }
            $user->setRelation('customerProfile', $customer);
        }

        return $this->issueTokenResponse($user, $data['device_name'], 'Signed in with Google.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->success(message: 'Logged out.');
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return $this->success(['email_verified' => true], 'Your email is already verified.');
        }

        $user->sendEmailVerificationNotification();

        return $this->success(
            ['email_verified' => false],
            'Verification link sent to '.$user->email.'.'
        );
    }

    private function issueTokenResponse(
        User $user,
        string $deviceName,
        string $message,
        int $status = 200,
        bool $pruneExistingTokens = true
    ): JsonResponse {
        $token = $user->createToken($deviceName, ['customer'], now()->addMinutes((int) config('sanctum.expiration')));
        if ($pruneExistingTokens) {
            $newTokenId = $token->accessToken->getKey();
            defer(static fn () => $user->tokens()
                ->where('name', $deviceName)
                ->where('id', '!=', $newTokenId)
                ->delete()
            );
        }

        return $this->success([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'customer' => CustomerProfileResource::make($user),
        ], $message, $status);
    }
}
