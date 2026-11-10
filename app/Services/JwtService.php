<?php

namespace App\Services;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class JwtService
{
    public function issue(int $userId): string
    {
        $now = time();
        $payload = [
            'iss' => config('jwt.issuer'),
            'sub' => (string) $userId,
            'iat' => $now,
            'exp' => $now + (config('jwt.ttl') * 60),
            'jti' => (string) Str::uuid(),
        ];

        return $this->encode(['alg' => 'HS256', 'typ' => 'JWT']).'.'.$this->encode($payload).'.'.$this->signature($this->encode(['alg' => 'HS256', 'typ' => 'JWT']).'.'.$this->encode($payload));
    }

    public function decode(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3 || ! hash_equals($this->signature($parts[0].'.'.$parts[1]), $parts[2])) {
            throw new AuthenticationException('Invalid token.');
        }

        $payload = json_decode($this->decodePart($parts[1]), true);
        if (! is_array($payload) || ($payload['exp'] ?? 0) < time() || Cache::has('jwt_revoked:'.($payload['jti'] ?? ''))) {
            throw new AuthenticationException('Token is expired or revoked.');
        }

        return $payload;
    }

    public function revoke(string $token): void
    {
        $payload = $this->decode($token);
        Cache::put('jwt_revoked:'.$payload['jti'], true, max(1, $payload['exp'] - time()));
    }

    private function signature(string $data): string
    {
        return $this->base64Url(hash_hmac('sha256', $data, $this->secret(), true));
    }

    private function encode(array $data): string
    {
        return $this->base64Url(json_encode($data, JSON_UNESCAPED_SLASHES));
    }

    private function decodePart(string $value): string
    {
        return base64_decode(strtr($value, '-_', '+/')) ?: '';
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function secret(): string
    {
        $secret = (string) config('jwt.secret');

        return str_starts_with($secret, 'base64:') ? (base64_decode(substr($secret, 7)) ?: $secret) : $secret;
    }
}
