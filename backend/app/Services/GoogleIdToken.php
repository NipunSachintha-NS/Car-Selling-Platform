<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Checks the ID token that Google's sign-in button gives the browser.
 *
 * @see https://developers.google.com/identity/gsi/web/guides/verify-google-id-token
 */
class GoogleIdToken
{
    private const CERTS_URL = 'https://www.googleapis.com/oauth2/v1/certs';

    private const ISSUERS = ['accounts.google.com', 'https://accounts.google.com'];

    public function enabled(): bool
    {
        return filled(config('services.google.client_id'));
    }

    /**
     * @return array<string, mixed>|null The token's claims, or null when it cannot be trusted.
     */
    public function verify(string $token): ?array
    {
        $parts = explode('.', $token);

        if (! $this->enabled() || count($parts) !== 3) {
            return null;
        }

        $header = json_decode($this->decode($parts[0]), true);
        $claims = json_decode($this->decode($parts[1]), true);

        if (! is_array($header) || ! is_array($claims) || ($header['alg'] ?? null) !== 'RS256') {
            return null;
        }

        $certificate = $this->certificates()[$header['kid'] ?? ''] ?? null;

        if (! $certificate || openssl_verify($parts[0].'.'.$parts[1], $this->decode($parts[2]), $certificate, OPENSSL_ALGO_SHA256) !== 1) {
            return null;
        }

        $trusted = ($claims['aud'] ?? null) === config('services.google.client_id')
            && in_array($claims['iss'] ?? null, self::ISSUERS, true)
            && ($claims['exp'] ?? 0) > now()->timestamp
            && filled($claims['sub'] ?? null)
            && filled($claims['email'] ?? null)
            && ($claims['email_verified'] ?? false) === true;

        return $trusted ? $claims : null;
    }

    /**
     * @return array<string, string> Google's current public certificates by key ID.
     */
    private function certificates(): array
    {
        return Cache::remember('google-id-token-certs', now()->addHour(), fn (): array => Http::timeout(5)
            ->get(self::CERTS_URL)
            ->throw()
            ->json());
    }

    private function decode(string $value): string
    {
        return (string) base64_decode(strtr($value, '-_', '+/'));
    }
}
