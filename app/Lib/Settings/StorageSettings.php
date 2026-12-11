<?php
declare(strict_types=1);

namespace App\Lib\Settings;
use App\Models\Enums\FileCategory;

use RuntimeException;

final readonly class StorageSettings 
{
    private const string DATA_KEY = 'storage';

    public function __construct(
        public string $driver,
        public string $path,
        public string $internalUrlPrefix,
        public bool $useXAccel,
        public S3Settings $s3,
        private array $fileCategories,
    ){}

    public static function fromData(array $data) : self
    {
        $storage = $data[self::DATA_KEY] ?? [];
        $driver  = (string) ($storage['driver'] ?? 'local');

        if (!in_array($driver, ['local', 's3'], true)) {
            throw new RuntimeException("Unsupported storage driver '$driver'");
        }

        return new self(
            driver: $driver,
            path: $storage['path'] ?? throw new RuntimeException('No uploads path provided'),
            internalUrlPrefix: $storage['internal_url_prefix'] ?? '/internal-files',
            useXAccel: $driver === 'local' && (bool) ($storage['use_x_accel'] ?? false),
            s3: S3Settings::fromData($storage['s3'] ?? []),
            fileCategories: self::normalizeCategories($storage['categories'] ?? [])
        );
    }

    public function fileMaxSize(FileCategory $category): int
    {
        return $this->fileConfig($category)['max_size'];
    }

    /** @return array<string, string> MIME → расширение */
    public function fileAllowedMimes(FileCategory $category): array
    {
        return $this->fileConfig($category)['mimes'];
    }

    public function fileIsPublic(FileCategory $category): bool
    {
        return $this->fileConfig($category)['public'];
    }

    public function isS3(): bool
    {
        return $this->driver === 's3';
    }

    // ---------- internals ----------

    /**
     * @return array{max_size: int, mimes: array<string, string>, public: bool}
     */
    private function fileConfig(FileCategory $category): array
    {
        $config = $this->fileCategories[$category->value] ?? null;

        if ($config === null) {
            throw new RuntimeException(
                "File category '{$category->value}' is not configured in settings"
            );
        }

        return $config;
    }

    /**
     * @param  array<string, mixed> $raw
     * @return array<string, array{max_size: int, mimes: array<string, string>, public: bool}>
     */
    private static function normalizeCategories(array $raw): array
    {
        $result = [];

        foreach ($raw as $name => $config) {
            if (!is_array($config)) {
                throw new RuntimeException("Invalid config for file category '$name'");
            }

            $maxSize = $config['max_size'] ?? null;
            $mimes   = $config['mimes'] ?? null;
            $public  = $config['public'] ?? false;

            if (!is_int($maxSize) || $maxSize <= 0) {
                throw new RuntimeException("Invalid 'max_size' for category '$name'");
            }

            if (!is_array($mimes) || $mimes === []) {
                throw new RuntimeException("Invalid 'mimes' for category '$name'");
            }

            $result[$name] = [
                'max_size' => $maxSize,
                'mimes'    => $mimes,
                'public'   => (bool) $public,
            ];
        }

        return $result;
    }
}
