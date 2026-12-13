<?php
declare(strict_types=1);

namespace App\Lib\Settings;

final readonly class RateLimitRule
{
    public function __construct(
        public int $limit,
        public int $window,
        public ?string $group = null,
    ) {}
}
