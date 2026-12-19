<?php
declare(strict_types=1);

namespace App\Cache\Auth;

interface PassResetCache
{
    public function get(int $userId): ?string;

    public function set(int $userId, string $token, int $ttl = 300): void;

    /**
     * Atomically compare the cached token hash and delete it on match.
     * Returns false when the entry is missing or belongs to another token.
     */
    public function consume(int $userId, string $expectedHash): bool;

    public function forget(int $userId): void;
}