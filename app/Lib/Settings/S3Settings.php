<?php
declare(strict_types=1);

namespace App\Lib\Settings;

use RuntimeException;

final readonly class S3Settings
{
    public function __construct(
        public string $endpoint,
        public string $region,
        public string $bucket,
        public string $accessKey,
        public string $secretKey,
        public bool $usePathStyle,
        public string $prefix,
    ) {}

    public static function fromData(array $data): self
    {
        return new self(
            endpoint: rtrim((string) ($data['endpoint'] ?? ''), '/'),
            region: (string) ($data['region'] ?? 'us-east-1'),
            bucket: (string) ($data['bucket'] ?? ''),
            accessKey: (string) ($data['access_key'] ?? ''),
            secretKey: (string) ($data['secret_key'] ?? ''),
            usePathStyle: (bool) ($data['use_path_style'] ?? true),
            prefix: trim((string) ($data['prefix'] ?? ''), '/'),
        );
    }

    public function assertConfigured(): void
    {
        foreach ([
            'S3_ENDPOINT' => $this->endpoint,
            'S3_BUCKET' => $this->bucket,
            'S3_ACCESS_KEY' => $this->accessKey,
            'S3_SECRET_KEY' => $this->secretKey,
        ] as $name => $value) {
            if ($value === '') {
                throw new RuntimeException("$name is not configured");
            }
        }
    }
}
