<?php
declare(strict_types=1);

namespace App\Lib\Logging;

use Throwable;

interface Logger
{
    public function log(string $level, string $message, array $context = []): void;

    public function debug(string $message, array $context = []): void;

    public function info(string $message, array $context = []): void;

    public function warning(string $message, array $context = []): void;

    public function error(string $message, array $context = []): void;

    public function critical(string $message, array $context = []): void;

    public function exception(
        Throwable $exception,
        string $level = LogLevel::ERROR,
        array $context = [],
    ): void;
}
