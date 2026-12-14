<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Core\Http\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

/**
 * Allows any authenticated Rider, Admin, Manager (or Customer) to upload a
 * compressed (<200 KB) profile avatar image stored serverlessly as a data URI
 * and served via /media/users/{user}/avatar.
 */
class ProfileAvatarController extends Controller
{
    use ApiResponses;

    private const MAX_AVATAR_BYTES = 200 * 1024;

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'avatar_data' => ['required', 'string', 'max:350000'],
        ]);

        $raw = trim((string) $validated['avatar_data']);
        if (! preg_match('#^data:image/(jpeg|jpg|png|webp);base64,([A-Za-z0-9+/=\r\n]+)$#i', $raw, $matches)) {
            throw ValidationException::withMessages([
                'avatar_data' => 'Please upload a valid JPEG, PNG, or WebP image.',
            ]);
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) === 0) {
            throw ValidationException::withMessages([
                'avatar_data' => 'Invalid image encoding.',
            ]);
        }

        if (strlen($binary) > self::MAX_AVATAR_BYTES) {
            throw ValidationException::withMessages([
                'avatar_data' => 'Profile image must be smaller than 200 KB.',
            ]);
        }

        $mime = strtolower($matches[1]) === 'jpg' ? 'jpeg' : strtolower($matches[1]);
        $normalized = 'data:image/'.$mime.';base64,'.base64_encode($binary);

        $user = $request->user();
        $user->google_avatar_url = $normalized;
        $user->updated_at = now();
        $user->save();

        return $this->success([
            'avatar_url' => $user->avatarUrl(),
            'size_kb' => (int) max(1, round(strlen($binary) / 1024)),
        ], 'Profile image updated successfully.');
    }
}
