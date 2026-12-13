<?php
declare(strict_types=1);

namespace App\Lib\Settings;

use App\Http\Route;
use InvalidArgumentException;

final readonly class RateLimitSettings
{
    private const string DATA_KEY = 'rate_limit';

    /**
     * @param array<string, RateLimitRule> $routes
     */
    public function __construct(
        public bool $enabled,
        public RateLimitRule $default,
        public array $routes,
    ) {}

    public static function fromData(array $data): self
    {
        $rateLimit = $data[self::DATA_KEY] ?? [];
        $default = $rateLimit['default'] ?? [];

        $routes = [];
        $groups = [];
        foreach ($rateLimit['routes'] ?? [] as $name => $config) {
            if (!is_array($config)) {
                continue;
            }

            $limit = (int) ($config['limit'] ?? 0);
            $window = (int) ($config['window'] ?? 60);
            $group = isset($config['group']) && is_string($config['group'])
                ? trim($config['group'])
                : '';
            $group = $group !== '' ? $group : null;

            if ($group !== null) {
                $signature = $limit . ':' . $window;
                if (isset($groups[$group]) && $groups[$group] !== $signature) {
                    throw new InvalidArgumentException(
                        "Rate limit group '{$group}' must use the same limit/window for every route"
                    );
                }
                $groups[$group] = $signature;
            }

            $routes[(string) $name] = new RateLimitRule(
                limit: $limit,
                window: $window,
                group: $group,
            );
        }

        return new self(
            enabled: filter_var($rateLimit['enabled'] ?? true, FILTER_VALIDATE_BOOL),
            default: new RateLimitRule(
                limit: (int) ($default['limit'] ?? 120),
                window: (int) ($default['window'] ?? 60),
            ),
            routes: $routes,
        );
    }

    public function ruleFor(Route $route): ?RateLimitRule
    {
        if (!$this->enabled) {
            return null;
        }

        $rule = $route->name !== null
            ? ($this->routes[$route->name] ?? $this->default)
            : $this->default;

        if ($rule->limit <= 0 || $rule->window <= 0) {
            return null;
        }

        return $rule;
    }
}
