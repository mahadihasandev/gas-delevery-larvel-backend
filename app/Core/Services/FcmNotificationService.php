<?php

namespace App\Core\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Lightweight Firebase Cloud Messaging (FCM) HTTP v1 sender.
 * Uses native PHP OpenSSL RS256 JWT signing + OAuth2 token caching so it runs
 * cleanly on Vercel serverless without heavy SDK dependencies.
 */
class FcmNotificationService
{
    private const OAUTH_TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const FCM_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    public function isConfigured(): bool
    {
        return $this->resolveCredentials() !== null;
    }

    /**
     * Send a push notification to a User if they have a registered FCM device token.
     *
     * @param  array<string, scalar|null>  $data
     */
    public function sendToUser(
        ?User $user,
        string $title,
        string $body,
        array $data = [],
        ?string $channelId = null
    ): bool {
        if ($user === null || ! filled($user->fcm_token)) {
            return false;
        }

        $result = $this->sendToToken((string) $user->fcm_token, $title, $body, $data, $channelId);

        if ($result === 'unregistered') {
            $user->forceFill([
                'fcm_token' => null,
                'fcm_token_updated_at' => null,
            ])->save();

            return false;
        }

        return $result === 'sent';
    }

    /**
     * Broadcast a push notification to all active customers who have registered an FCM device token.
     *
     * @param  array<string, scalar|null>  $data
     * @return int number of customers notified successfully
     */
    public function sendToCustomers(
        string $title,
        string $body,
        array $data = [],
        ?string $channelId = 'gas_delivery_order_updates'
    ): int {
        if (! $this->isConfigured()) {
            return 0;
        }

        $sentCount = 0;

        User::query()
            ->customers()
            ->active()
            ->whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->chunkById(100, function ($customers) use ($title, $body, $data, $channelId, &$sentCount): void {
                foreach ($customers as $customer) {
                    if ($this->sendToUser($customer, $title, $body, $data, $channelId)) {
                        $sentCount++;
                    }
                }
            });

        return $sentCount;
    }

    /**
     * Send a push notification directly to an FCM registration token.
     *
     * @param  array<string, scalar|null>  $data
     * @return 'sent'|'unregistered'|'skipped'|'failed'
     */
    public function sendToToken(
        string $token,
        string $title,
        string $body,
        array $data = [],
        ?string $channelId = null
    ): string {
        $credentials = $this->resolveCredentials();
        if ($credentials === null) {
            return 'skipped';
        }

        try {
            $accessToken = $this->getAccessToken($credentials);
            if ($accessToken === null) {
                return 'failed';
            }

            $stringData = [];
            foreach ($data as $key => $value) {
                if ($value !== null) {
                    $stringData[(string) $key] = (string) $value;
                }
            }
            $stringData['title'] = $title;
            $stringData['body'] = $body;

            $androidNotification = [
                'sound' => 'default',
            ];
            if ($channelId !== null && $channelId !== '') {
                $androidNotification['channel_id'] = $channelId;
            }

            $payload = [
                'message' => [
                    'token' => $token,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                    ],
                    'data' => $stringData,
                    'android' => [
                        'priority' => 'HIGH',
                        'notification' => $androidNotification,
                    ],
                ],
            ];

            $url = sprintf(
                'https://fcm.googleapis.com/v1/projects/%s/messages:send',
                rawurlencode($credentials['project_id'])
            );

            $response = Http::timeout(8)
                ->withToken($accessToken)
                ->acceptJson()
                ->post($url, $payload);

            if ($response->successful()) {
                return 'sent';
            }

            $errorCode = (string) ($response->json('error.details.0.errorCode')
                ?? $response->json('error.status')
                ?? '');

            if ($response->status() === 404 || strtoupper($errorCode) === 'UNREGISTERED') {
                return 'unregistered';
            }

            Log::warning('FCM v1 send failed', [
                'status' => $response->status(),
                'error_code' => $errorCode,
                'message' => $response->json('error.message'),
            ]);

            return 'failed';
        } catch (\Throwable $e) {
            Log::warning('FCM v1 exception', [
                'exception' => $e->getMessage(),
            ]);

            return 'failed';
        }
    }

    /**
     * @return array{project_id: string, client_email: string, private_key: string}|null
     */
    private function resolveCredentials(): ?array
    {
        $projectId = trim((string) config('services.firebase.project_id', ''));
        $clientEmail = trim((string) config('services.firebase.client_email', ''));
        $privateKey = (string) config('services.firebase.private_key', '');

        if ($projectId !== '' && $clientEmail !== '' && trim($privateKey) !== '') {
            return [
                'project_id' => $projectId,
                'client_email' => $clientEmail,
                'private_key' => $this->normalizePrivateKey($privateKey),
            ];
        }

        $jsonRaw = trim((string) config('services.firebase.credentials_json', ''));
        if ($jsonRaw !== '') {
            $decoded = json_decode($jsonRaw, true);
            if (is_array($decoded)) {
                return $this->extractFromDecoded($decoded);
            }
        }

        // Skip filesystem fallback during automated tests unless explicitly configured
        $path = trim((string) config('services.firebase.credentials_path', ''));
        if ($path !== '' && is_file($path) && is_readable($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (is_array($decoded)) {
                return $this->extractFromDecoded($decoded);
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $decoded
     * @return array{project_id: string, client_email: string, private_key: string}|null
     */
    private function extractFromDecoded(array $decoded): ?array
    {
        $projectId = trim((string) ($decoded['project_id'] ?? ''));
        $clientEmail = trim((string) ($decoded['client_email'] ?? ''));
        $privateKey = (string) ($decoded['private_key'] ?? '');

        if ($projectId === '' || $clientEmail === '' || trim($privateKey) === '') {
            return null;
        }

        return [
            'project_id' => $projectId,
            'client_email' => $clientEmail,
            'private_key' => $this->normalizePrivateKey($privateKey),
        ];
    }

    private function normalizePrivateKey(string $key): string
    {
        return str_replace(['\\n', "\r\n"], "\n", trim($key));
    }

    /**
     * @param  array{project_id: string, client_email: string, private_key: string}  $credentials
     */
    private function getAccessToken(array $credentials): ?string
    {
        $cacheKey = 'fcm_oauth_token_'.sha1($credentials['project_id'].'|'.$credentials['client_email']);

        /** @var string|null $cached */
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $jwt = $this->createSignedJwt($credentials['client_email'], $credentials['private_key']);
        if ($jwt === null) {
            return null;
        }

        $response = Http::timeout(8)
            ->asForm()
            ->acceptJson()
            ->post(self::OAUTH_TOKEN_URL, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

        if (! $response->successful()) {
            Log::warning('FCM OAuth token exchange failed', [
                'status' => $response->status(),
                'body' => $response->json('error_description') ?? $response->json('error'),
            ]);

            return null;
        }

        $accessToken = (string) ($response->json('access_token') ?? '');
        if ($accessToken === '') {
            return null;
        }

        $expiresIn = max(60, ((int) ($response->json('expires_in') ?? 3600)) - 300);
        Cache::put($cacheKey, $accessToken, now()->addSeconds($expiresIn));

        return $accessToken;
    }

    private function createSignedJwt(string $clientEmail, string $privateKey): ?string
    {
        $now = time();
        $header = $this->base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode((string) json_encode([
            'iss' => $clientEmail,
            'sub' => $clientEmail,
            'aud' => self::OAUTH_TOKEN_URL,
            'scope' => self::FCM_SCOPE,
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $signingInput = $header.'.'.$claims;
        $signature = '';

        $signed = @openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        if (! $signed) {
            Log::warning('FCM JWT signing failed — check FIREBASE_PRIVATE_KEY formatting');

            return null;
        }

        return $signingInput.'.'.$this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
