<?php
declare(strict_types=1);

namespace App\Storage;

use RuntimeException;

final class ObjectKey
{
    public static function build(string $uuid, string $extension): string
    {
        $clean = str_replace('-', '', $uuid);

        if (strlen($clean) < 4) {
            throw new RuntimeException("Invalid UUID: $uuid");
        }

        $first  = substr($clean, 0, 2);
        $second = substr($clean, 2, 2);

        return "$first/$second/$uuid.$extension";
    }
}
