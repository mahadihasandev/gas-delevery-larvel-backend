<?php

namespace App\Modules\Auth\Services;

use App\Core\Exceptions\BusinessRuleException;
use App\Modules\Auth\Contracts\GoogleIdTokenVerifier;
use Illuminate\Support\Facades\Http;

/**
 * Verifies Google OAuth / Firebase ID tokens against Google's tokeninfo endpoint
 * and validates the audience against GOOGLE_CLIENT_IDS / FIREBASE_PROJECT_ID.
 */
class HttpGoogleIdTokenVerifier implements GoogleIdTokenVerifier
{
    public function verify(string $idToken): array
    {
        $allowedAudiences = array_values(array_unique(array_filter([
            ...config('services.google.client_ids', []),
            config('services.google.firebase_project_id'),
            config('services.firebase.project_id'),
        ])));

        if ($allowedAudiences === []) {
            throw BusinessRuleException::because(
                'Google Sign-In is not configured on the server yet. Add GOOGLE_CLIENT_IDS or FIREBASE_PROJECT_ID in .env.'
            );
        }

        $response = Http::timeout(8)
            ->acceptJson()
            ->get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $idToken]);

        if (! $response->successful()) {
            throw BusinessRuleException::because('Invalid or expired Google sign-in token.');
        }

        $payload = $response->json();
        $aud = (string) ($payload['aud'] ?? '');
        $azp = (string) ($payload['azp'] ?? '');
        $sub = (string) ($payload['sub'] ?? '');
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $verified = filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $audienceMatched = ($aud !== '' && in_array($aud, $allowedAudiences, true))
            || ($azp !== '' && in_array($azp, $allowedAudiences, true));

        if (! $audienceMatched) {
            throw BusinessRuleException::because('Google token audience does not match this application.');
        }

        if ($sub === '' || $email === '' || ! $verified) {
            throw BusinessRuleException::because('Your Google account must have a verified email address.');
        }

        $picture = isset($payload['picture']) ? trim((string) $payload['picture']) : null;

        return [
            'sub' => $sub,
            'email' => $email,
            'email_verified' => true,
            'name' => isset($payload['name']) ? trim((string) $payload['name']) : null,
            'picture' => $picture !== '' ? $picture : null,
        ];
    }
}
