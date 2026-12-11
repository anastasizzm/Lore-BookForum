<?php
declare(strict_types=1);

namespace App\Storage;

use App\Models\Files\StoredFile;

interface FileStorage
{
    /**
     * Кладёт файл в storage. Возвращает относительный путь.
     *
     * @param string $localPath  путь к временному файлу (tmp upload)
     */
    public function store(
        string $localPath,
        string $uuid,
        string $extension,
        string $mimeType,
    ): StoredFile;

    public function delete(string $path): void;

    public function exists(string $path): bool;

    /**
     * Читает объект чанками. Позволяет одинаково отдавать файлы
     * из локального диска и из S3-совместимого хранилища.
     *
     * @return iterable<string>
     */
    public function readChunks(string $path, int $offset = 0, ?int $length = null): iterable;
}
