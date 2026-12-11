<?php
declare(strict_types=1);

namespace App\Lib\Settings;

final readonly class LogSettings
{
    private const string DATA_KEY = 'logging';

    public function __construct(
        public string $path,
        public string $level,
        public bool $logRequests,
        public bool $logRequestBody,
        public int $retentionDays,
    ) {}

    public static function fromData(array $data): self
    {
        $log = $data[self::DATA_KEY] ?? [];
        $level = strtolower((string) ($log['level'] ?? 'info'));

        if (!in_array($level, ['debug', 'info', 'notice', 'warning', 'error', 'critical'], true)) {
            $level = 'info';
        }

        return new self(
            path: rtrim((string) ($log['path'] ?? ''), '/\\'),
            level: $level,
            logRequests: filter_var($log['log_requests'] ?? true, FILTER_VALIDATE_BOOL),
            logRequestBody: filter_var($log['log_request_body'] ?? false, FILTER_VALIDATE_BOOL),
            retentionDays: max(1, (int) ($log['retention_days'] ?? 14)),
        );
    }
}
