<?php
declare(strict_types=1);

namespace App\Lib\Logging;

use Throwable;

use App\Constants;
use App\Http\HttpContext;
use App\Http\Request;

final class RequestContext
{
    /** Keys that must never appear in application logs. */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirm',
        'token',
        '_token',
        'csrf_token',
        'access_token',
        'refresh_token',
        'secret',
        'pass',
        'pass_hash',
    ];

    /**
     * @return array<string, mixed>
     */
    public static function from(HttpContext $ctx, bool $includeBody = false): array
    {
        $route = $ctx->route->name
            ?? ($ctx->route->method . ' ' . $ctx->route->path);

        return self::fromRequest($ctx->request, $includeBody, $route);
    }

    /**
     * @return array<string, mixed>
     */
    public static function fromRequest(
        Request $request,
        bool $includeBody = false,
        ?string $route = null,
    ): array {
        $context = [
            'request_id' => $request->getAttribute(Constants::REQUEST_ID_ATTR),
            'method' => $request->method,
            'path' => self::redactPath($request->path, $route),
            'route' => $route,
            'query' => self::redactArray($request->query),
            'ip' => $request->server['REMOTE_ADDR'] ?? null,
            'user_id' => $request->getAttribute(Constants::USER_ID_ATTR),
            'headers' => self::headers($request),
        ];

        if ($includeBody) {
            $context['body'] = self::redactArray(self::body($request));
        }

        return $context;
    }

    /**
     * @return array<string, string|null>
     */
    private static function headers(Request $request): array
    {
        $names = [
            'user-agent',
            'referer',
            'content-type',
            'accept',
            'x-forwarded-for',
            'cf-connecting-ip',
            'x-request-id',
            'tailscale-user-login',
            'tailscale-user-name',
        ];

        $headers = [];
        foreach ($names as $name) {
            $value = $request->getHeader($name);
            if ($value !== null) {
                $headers[$name] = $name === 'referer'
                    ? self::redactReferer($value)
                    : $value;
            }
        }

        return $headers;
    }

    private static function body(Request $request): mixed
    {
        try {
            return $request->body();
        } catch (Throwable $e) {
            return '[body unavailable: ' . $e::class . ']';
        }
    }

    private static function redactPath(string $path, ?string $route): string
    {
        if ($route === 'password.reset' || preg_match('#^/auth/password-reset/[^/]+$#', $path)) {
            return '/auth/password-reset/{token}';
        }

        if ($route === 'verify.mail' || preg_match('#^/auth/verify/[^/]+$#', $path)) {
            return '/auth/verify/{token}';
        }

        return $path;
    }

    private static function redactReferer(string $referer): string
    {
        $parts = parse_url($referer);
        if ($parts === false || !isset($parts['path'])) {
            return $referer;
        }

        $path = (string) $parts['path'];
        $redactedPath = self::redactPath($path, null);
        if ($redactedPath === $path) {
            return $referer;
        }

        $origin = '';
        if (isset($parts['scheme'], $parts['host'])) {
            $origin = $parts['scheme'] . '://' . $parts['host'];
            if (isset($parts['port'])) {
                $origin .= ':' . $parts['port'];
            }
        }

        return $origin . $redactedPath;
    }

    private static function redactArray(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        $redacted = [];
        foreach ($value as $key => $item) {
            if (is_string($key) && self::isSensitiveKey($key)) {
                $redacted[$key] = '[redacted]';
                continue;
            }

            $redacted[$key] = self::redactArray($item);
        }

        return $redacted;
    }

    private static function isSensitiveKey(string $key): bool
    {
        $key = strtolower(trim($key));

        if (in_array($key, self::SENSITIVE_KEYS, true)) {
            return true;
        }

        return str_contains($key, 'password')
            || str_contains($key, 'token')
            || str_contains($key, 'secret');
    }
}
