<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

class MobileAuthTokenService
{
    public const TOKEN_TTL_DAYS = 30;

    public function issue(User $user): array
    {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $cacheKey = $this->userTokensCacheKey($user);

        $this->cache()->lock($cacheKey.':lock', 5)->block(3, function () use ($token, $tokenHash, $user, $cacheKey): void {
            $this->cache()->put(
                $this->tokenCacheKey($tokenHash),
                $user->getKey(),
                now()->addDays(self::TOKEN_TTL_DAYS)
            );

            $userTokenHashes = $this->cache()->get($cacheKey, []);
            $userTokenHashes[] = $tokenHash;
            $this->cache()->put(
                $cacheKey,
                array_values(array_unique($userTokenHashes)),
                now()->addDays(self::TOKEN_TTL_DAYS)
            );
        });

        return [
            'token' => $token,
            'expires_at' => now()->addDays(self::TOKEN_TTL_DAYS)->toISOString(),
        ];
    }

    public function resolve(string $token): ?User
    {
        $tokenHash = hash('sha256', $token);
        $userId = $this->cache()->get($this->tokenCacheKey($tokenHash));

        if ($userId === null) {
            return null;
        }

        $user = User::query()
            ->whereKey($userId)
            ->where('role', 'user')
            ->where('status', 'active')
            ->first();

        if ($user === null) {
            $this->revoke($token);
        }

        return $user;
    }

    public function revoke(string $token, ?User $user = null): void
    {
        $tokenHash = hash('sha256', $token);
        $this->cache()->forget($this->tokenCacheKey($tokenHash));

        if ($user === null) {
            return;
        }

        $cacheKey = $this->userTokensCacheKey($user);
        $this->cache()->lock($cacheKey.':lock', 5)->block(3, function () use ($cacheKey, $tokenHash): void {
            $tokenHashes = $this->cache()->get($cacheKey, []);
            $tokenHashes = array_values(array_filter(
                $tokenHashes,
                static fn (string $hash): bool => !hash_equals($hash, $tokenHash)
            ));

            if ($tokenHashes === []) {
                $this->cache()->forget($cacheKey);
                return;
            }

            $this->cache()->put($cacheKey, $tokenHashes, now()->addDays(self::TOKEN_TTL_DAYS));
        });
    }

    public function revokeAllFor(User $user): void
    {
        $cacheKey = $this->userTokensCacheKey($user);
        $this->cache()->lock($cacheKey.':lock', 5)->block(3, function () use ($cacheKey): void {
            foreach ($this->cache()->get($cacheKey, []) as $tokenHash) {
                $this->cache()->forget($this->tokenCacheKey($tokenHash));
            }
            $this->cache()->forget($cacheKey);
        });
    }

    private function tokenCacheKey(string $tokenHash): string
    {
        return 'studymate:mobile-auth:token:'.$tokenHash;
    }

    private function userTokensCacheKey(User $user): string
    {
        return 'studymate:mobile-auth:user-tokens:'.$user->getKey();
    }

    private function cache(): Repository
    {
        return Cache::store('database');
    }
}
