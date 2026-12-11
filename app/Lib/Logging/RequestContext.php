<?php
declare(strict_types=1);

namespace App\Lib\Logging;

use Throwable;

use App\Constants;
use App\Http\HttpContext;
use App\Http\Request;

final class RequestContext
{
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
            'path' => $request->path,
            'route' => $route,
            'query' => $request->query,
            'ip' => $request->server['REMOTE_ADDR'] ?? null,
            'user_id' => $request->getAttribute(Constants::USER_ID_ATTR),
            'headers' => self::headers($request),
        ];

        if ($includeBody) {
            $context['body'] = self::body($request);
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
                $headers[$name] = $value;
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
}
