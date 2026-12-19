<?php
declare(strict_types=1);

namespace App\Lib\Logging;

final class LogLevel
{
    public const string DEBUG = 'debug';
    public const string INFO = 'info';
    public const string NOTICE = 'notice';
    public const string WARNING = 'warning';
    public const string ERROR = 'error';
    public const string CRITICAL = 'critical';

    private const array PRIORITIES = [
        self::DEBUG => 10,
        self::INFO => 20,
        self::NOTICE => 30,
        self::WARNING => 40,
        self::ERROR => 50,
        self::CRITICAL => 60,
    ];

    public static function isKnown(string $level): bool
    {
        return isset(self::PRIORITIES[$level]);
    }

    public static function priority(string $level): int
    {
        return self::PRIORITIES[$level] ?? self::PRIORITIES[self::INFO];
    }

    public static function isErrorLevel(string $level): bool
    {
        return self::priority($level) >= self::PRIORITIES[self::WARNING];
    }
}
