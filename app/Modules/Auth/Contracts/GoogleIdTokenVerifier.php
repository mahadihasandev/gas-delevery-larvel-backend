<?php

namespace App\Modules\Auth\Contracts;

interface GoogleIdTokenVerifier
{
    /**
     * Verifies a Google or Firebase ID token and returns normalized claims.
     *
     * @return array{sub: string, email: string, email_verified: bool, name: ?string, picture?: ?string}
     */
    public function verify(string $idToken): array;
}
