<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class JwtService
{
    public const TTL_SECONDS = 3600;

    public function issue(User $user, int $ttlSeconds = self::TTL_SECONDS): string
    {
        $now = time();
        $header = $this->base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'HS256'], JSON_THROW_ON_ERROR));
        $payload = $this->base64UrlEncode(json_encode([
            'sub' => $user->id,
            'role' => $user->role ?? 'user',
            'iat' => $now,
            'exp' => $now + $ttlSeconds,
            'jti' => (string) Str::uuid(),
        ], JSON_THROW_ON_ERROR));

        $signature = $this->base64UrlEncode(hash_hmac('sha256', "{$header}.{$payload}", $this->secret(), true));

        return "{$header}.{$payload}.{$signature}";
    }

    /** @return array<string, mixed>|null */
    public function verify(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;
        $expectedSig = $this->base64UrlEncode(hash_hmac('sha256', "{$headerB64}.{$payloadB64}", $this->secret(), true));
        if (! hash_equals($expectedSig, $sigB64)) {
            return null;
        }

        $header = json_decode($this->base64UrlDecode($headerB64), true);
        $payload = json_decode($this->base64UrlDecode($payloadB64), true);
        if (! is_array($header) || ($header['alg'] ?? null) !== 'HS256' || ! is_array($payload)) {
            return null;
        }

        if (! isset($payload['sub'], $payload['exp'], $payload['jti']) || $payload['exp'] <= time()) {
            return null;
        }

        if (Cache::has("jwt_revoked:{$payload['jti']}")) {
            return null;
        }

        return $payload;
    }

    public function revoke(string $token): void
    {
        $payload = $this->verify($token);
        if (! $payload) {
            return;
        }

        $ttl = max(1, (int) $payload['exp'] - time());
        Cache::put("jwt_revoked:{$payload['jti']}", true, $ttl);
    }

    private function secret(): string
    {
        // shortcut: shares APP_KEY so no extra JWT_SECRET env var is required; split to config/jwt.php if key rotation differs.
        return (string) config('app.key');
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return (string) base64_decode(strtr($data, '-_', '+/'), true);
    }
}
