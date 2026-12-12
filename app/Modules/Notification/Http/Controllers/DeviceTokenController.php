<?php

namespace App\Modules\Notification\Http\Controllers;

use App\Core\Http\Concerns\ApiResponses;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Registers or clears the Firebase Cloud Messaging (FCM) device token
 * for the currently authenticated Customer or Delivery Rider.
 */
class DeviceTokenController extends Controller
{
    use ApiResponses;

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'min:20', 'max:512'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $token = trim((string) $validated['token']);

        // Ensure a shared device never keeps the same FCM token attached to an older user account
        User::query()
            ->where('id', '!=', $user->id)
            ->where('fcm_token', $token)
            ->update([
                'fcm_token' => null,
                'fcm_token_updated_at' => null,
            ]);

        $user->forceFill([
            'fcm_token' => $token,
            'fcm_token_updated_at' => now(),
        ])->save();

        return $this->success([
            'registered' => true,
            'updated_at' => $user->fcm_token_updated_at?->toIso8601String(),
        ], 'Push notification token saved.');
    }

    public function destroy(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->forceFill([
            'fcm_token' => null,
            'fcm_token_updated_at' => null,
        ])->save();

        return $this->success([
            'registered' => false,
        ], 'Push notification token removed.');
    }
}
