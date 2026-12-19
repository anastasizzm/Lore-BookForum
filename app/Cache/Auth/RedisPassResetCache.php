<?php
declare(strict_types=1);

namespace App\Cache\Auth;

use App\Lib\Data\RedisClient;

final class RedisPassResetCache implements PassResetCache
{
    private const string PREFIX = 'pwd_reset:';

    public function __construct(private readonly RedisClient $redis) {}

    public function get(int $userId): ?string
    {
        return $this->redis->get(self::PREFIX . $userId);
    }

    public function set(int $userId, string $token, int $ttl = 300): void
    {

        $this->redis->setex(self::PREFIX . $userId, $ttl, $token);
    }

    public function consume(int $userId, string $expectedHash): bool
    {
        $script = <<<'LUA'
local current = redis.call('GET', KEYS[1])
if not current then
    return 0
end
if current ~= ARGV[1] then
    return 0
end
redis.call('DEL', KEYS[1])
return 1
LUA;

        $result = $this->redis->connection()->eval(
            $script,
            [self::PREFIX . $userId, $expectedHash],
            1,
        );

        return (int) $result === 1;
    }

    public function forget(int $userId): void
    {
        $this->redis->del(self::PREFIX . $userId);
    }
}