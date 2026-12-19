<?php
declare(strict_types=1);

namespace App\Lib\Logging;

use JsonException;
use Throwable;

use App\Lib\Settings\LogSettings;

final class FileLogger implements Logger
{
    private const int MAX_STRING_LENGTH = 1048576;
    private const int MAX_DEPTH = 10;

    private const array SENSITIVE_KEYS = [
        'password',
        'pass',
        'passwd',
        'pass_hash',
        'token',
        'access_token',
        'refresh_token',
        'authorization',
        'cookie',
        'set-cookie',
        'csrf',
        'csrf_token',
        'x-csrf-token',
        'secret',
        'private_key',
        'mail_password',
        'access_key',
        's3_access_key',
        's3_secret_key',
        'api_key',
        'jwt',
    ];

    private bool $directoryReady = false;
    private static bool $cleanupDone = false;

    public function __construct(
        private readonly LogSettings $settings,
    ) {
        $this->directoryReady = $this->ensureDirectory();
        $this->cleanupOldFiles();
    }

    public function log(string $level, string $message, array $context = []): void
    {
        if (!LogLevel::isKnown($level)) {
            $level = LogLevel::INFO;
        }

        if (LogLevel::priority($level) < LogLevel::priority($this->settings->level)) {
            return;
        }

        $this->write($level, $message, $context);
    }

    public function debug(string $message, array $context = []): void
    {
        $this->log(LogLevel::DEBUG, $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->log(LogLevel::INFO, $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->log(LogLevel::WARNING, $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log(LogLevel::ERROR, $message, $context);
    }

    public function critical(string $message, array $context = []): void
    {
        $this->log(LogLevel::CRITICAL, $message, $context);
    }

    public function exception(
        Throwable $exception,
        string $level = LogLevel::ERROR,
        array $context = [],
    ): void {
        $context['exception'] = $this->exceptionData($exception);
        $this->log($level, 'Exception', $context);
    }

    private function write(string $level, string $message, array $context): void
    {
        if (!$this->directoryReady || $this->settings->path === '') {
            $this->fallback($level, $message, $context);
            return;
        }

        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        $event = [
            'time' => $now->format(DATE_ATOM),
            'level' => $level,
            'message' => $message,
            'context' => $this->redact($context),
        ];

        try {
            $line = json_encode(
                $event,
                JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_INVALID_UTF8_SUBSTITUTE
                | JSON_THROW_ON_ERROR
            );
        } catch (JsonException $e) {
            error_log('[logger] failed to encode log event: ' . $e->getMessage());
            return;
        }

        $file = $this->settings->path . '/' . $this->filePrefix($level)
            . $now->format('Y-m-d') . '.log';

        $written = @file_put_contents($file, $line . "\n", FILE_APPEND | LOCK_EX);

        if ($written === false) {
            $this->fallback($level, $message, $context);
        }
    }

    private function filePrefix(string $level): string
    {
        return LogLevel::isErrorLevel($level) ? 'error-' : 'app-';
    }

    private function ensureDirectory(): bool
    {
        $path = $this->settings->path;

        if ($path === '') {
            return false;
        }

        if (is_dir($path)) {
            return is_writable($path);
        }

        if (!@mkdir($path, 0775, true) && !is_dir($path)) {
            return false;
        }

        return is_writable($path);
    }

    private function cleanupOldFiles(): void
    {
        if (self::$cleanupDone || $this->settings->path === '') {
            return;
        }

        self::$cleanupDone = true;

        $threshold = time() - ($this->settings->retentionDays * 86400);
        $patterns = [
            $this->settings->path . '/app-*.log',
            $this->settings->path . '/error-*.log',
        ];

        foreach ($patterns as $pattern) {
            foreach (glob($pattern) ?: [] as $file) {
                $modified = @filemtime($file);
                if ($modified !== false && $modified < $threshold) {
                    @unlink($file);
                }
            }
        }
    }

    private function fallback(string $level, string $message, array $context): void
    {
        error_log(sprintf(
            '[logger] %s %s %s',
            strtoupper($level),
            $message,
            json_encode($this->redact($context), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                ?: '{}'
        ));
    }

    private function exceptionData(Throwable $exception): array
    {
        $data = [
            'class' => $exception::class,
            'message' => $exception->getMessage(),
            'code' => $exception->getCode(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
        ];

        $previous = $exception->getPrevious();
        if ($previous !== null) {
            $data['previous'] = $this->exceptionData($previous);
        }

        return $data;
    }

    private function redact(mixed $value, int $depth = 0): mixed
    {
        if ($depth > self::MAX_DEPTH) {
            return '[max-depth]';
        }

        if (is_array($value)) {
            $result = [];
            foreach ($value as $key => $item) {
                if (is_string($key) && $this->isSensitiveKey($key)) {
                    $result[$key] = '[REDACTED]';
                    continue;
                }

                $result[$key] = $this->redact($item, $depth + 1);
            }

            return $result;
        }

        if (is_string($value)) {
            if (strlen($value) > self::MAX_STRING_LENGTH) {
                return substr($value, 0, self::MAX_STRING_LENGTH) . '...[truncated]';
            }

            return $value;
        }

        if (is_object($value)) {
            if ($value instanceof Throwable) {
                return $this->exceptionData($value);
            }

            return '[object ' . get_debug_type($value) . ']';
        }

        return $value;
    }

    private function isSensitiveKey(string $key): bool
    {
        $key = strtolower($key);

        if (in_array($key, self::SENSITIVE_KEYS, true)) {
            return true;
        }

        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if (str_contains($key, $sensitive)) {
                return true;
            }
        }

        return false;
    }
}
