<?php
declare(strict_types=1);

namespace App\Storage;

use RuntimeException;
use App\Models\Files\StoredFile;
use App\Lib\Settings\StorageSettings;
use App\Models\Enums\FileCategory;

final class LocalFileStorage implements FileStorage
{
    private const int PERMISSIONS = 0755;

    public function __construct(
        private readonly StorageSettings $settings
    ){
        if (!is_dir($settings->path))
        {
           if (!mkdir($settings->path, self::PERMISSIONS, true) && !is_dir($settings->path)) {
                throw new RuntimeException("Cannot create storage root: {$settings->path}");
            } 
        }
    }

    public function store(
        string $localPath,
        string $uuid,
        string $extension,
        string $mimeType,
    ): StoredFile {
        $relative = ObjectKey::build($uuid, $extension);
        $absolute = $this->absolutePath($relative);
        $dir = dirname($absolute); 

        if(!is_dir($dir) && !mkdir($dir, self::PERMISSIONS, true) && !is_dir($dir))
            throw new RuntimeException("Cannot create dir: $absolute");

        if (!move_uploaded_file($localPath, $absolute)) {
            throw new RuntimeException("Cannot move file to: $absolute");
        }

        $size = filesize($absolute);

        if ($size === false) {
            throw new RuntimeException("Cannot stat file: $absolute");
        }

        return new StoredFile(
            path:     $relative,
            mimeType: $mimeType,
            size:     $size,
        );
    }

    public function delete(string $path): void
    {
        $absolute = $this->settings->path . '/' . $path;

        if (is_file($absolute)) {
            unlink($absolute);

            $this->cleanupEmptyDirs(dirname($absolute));
        }
    }

    public function exists(string $path): bool
    {
        return is_file($this->settings->path . '/' . $path);
    }

    public function readChunks(string $path, int $offset = 0, ?int $length = null): iterable
    {
        $handle = fopen($this->absolutePath($path), 'rb');

        if ($handle === false) {
            throw new RuntimeException("Cannot open file: {$path}");
        }

        try {
            if ($offset > 0) {
                fseek($handle, $offset);
            }

            $remaining = $length;

            while (!feof($handle)) {
                $chunkSize = $remaining === null ? 8192 : min(8192, $remaining);

                if ($chunkSize <= 0) {
                    break;
                }

                $chunk = fread($handle, $chunkSize);

                if ($chunk === false || $chunk === '') {
                    break;
                }

                if ($remaining !== null) {
                    $remaining -= strlen($chunk);
                }

                yield $chunk;
            }
        } finally {
            fclose($handle);
        }
    }

    private function absolutePath(string $path): string
    {
        return $this->settings->path . '/' . $path;
    }

    private function cleanupEmptyDirs(string $dir): void
    {
        $root = $this->settings->path;
        while (str_starts_with($dir, $root) && $dir !== $root) {
            if (!is_dir($dir) || count(scandir($dir)) > 2) {
                return;
            }

            rmdir($dir);
            $dir = dirname($dir);
        }
    }
}
