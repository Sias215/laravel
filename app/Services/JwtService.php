<?php

namespace App\Services;

use App\Models\Admin;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;

class JwtService
{
    public function issue(Admin $admin): string
    {
        $now = time();
        $ttl = $this->ttl();

        return JWT::encode([
            'iss' => config('app.url'),
            'sub' => (string) $admin->id,
            'username' => $admin->username,
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $ttl,
        ], $this->secret(), $this->algo());
    }

    public function decode(string $token): object
    {
        return JWT::decode($token, new Key($this->secret(), $this->algo()));
    }

    public function ttl(): int
    {
        return max(60, (int) config('jwt.ttl', 7200));
    }

    private function secret(): string
    {
        $secret = (string) config('jwt.secret');

        if ($secret === '') {
            throw new RuntimeException('JWT_SECRET 未配置');
        }

        return $secret;
    }

    private function algo(): string
    {
        return (string) config('jwt.algo', 'HS256');
    }
}
