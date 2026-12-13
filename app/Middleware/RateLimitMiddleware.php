<?php
declare(strict_types=1);

namespace App\Middleware;

use RateLimit\Rate;
use RateLimit\RedisRateLimiter;
use Throwable;

use App\ErrorCodes;
use App\Extensions\ResponseTemplates;
use App\Http\HttpContext;
use App\Http\Middleware;
use App\Http\Response;
use App\Http\UrlGenerator;
use App\Lib\Data\RedisClient;
use App\Lib\I18n\Translator;
use App\Lib\Logging\LogLevel;
use App\Lib\Logging\Logger;
use App\Lib\Logging\RequestContext;
use App\Lib\Settings\RateLimitSettings;
use App\Lib\Settings\RateLimitRule;
use App\Lib\View;
use App\Models\Errors\Error;

final class RateLimitMiddleware implements Middleware
{
    public function __construct(
        private readonly RateLimitSettings $settings,
        private readonly RedisClient $redis,
        private readonly Translator $translator,
        private readonly UrlGenerator $url,
        private readonly Logger $logger,
    ) {}

    public function handle(HttpContext $ctx, callable $next): Response
    {
        $rule = $this->settings->ruleFor($ctx->route);

        if ($rule === null) {
            return $next($ctx);
        }

        try {
            $limiter = new RedisRateLimiter(
                Rate::custom($rule->limit, $rule->window),
                $this->redis->connection(),
                'rl:'
            );

            $status = $limiter->limitSilently($this->identifier($ctx, $rule));
        } catch (Throwable $e) {
            // A rate limiter outage must not take the whole application down.
            $this->logger->exception($e, LogLevel::ERROR, [
                'request' => RequestContext::from($ctx),
                'component' => 'rate-limiter',
            ]);

            return $next($ctx);
        }

        $headers = [
            'X-RateLimit-Limit' => (string) $status->getLimit(),
            'X-RateLimit-Remaining' => (string) $status->getRemainingAttempts(),
            'X-RateLimit-Reset' => (string) $status->getResetAt()->getTimestamp(),
        ];

        if ($status->limitExceeded()) {
            $headers['Retry-After'] = (string) max(
                0,
                $status->getResetAt()->getTimestamp() - time()
            );

            return $this->tooManyRequests($ctx, $headers);
        }

        $response = $next($ctx);

        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }

    private function identifier(HttpContext $ctx, RateLimitRule $rule): string
    {
        $ip = (string) ($ctx->request->server['REMOTE_ADDR'] ?? 'unknown');
        $bucket = $rule->group
            ?? $ctx->route->name
            ?? ($ctx->route->method . '_' . $ctx->route->path);

        $bucket = preg_replace('/[^a-zA-Z0-9_.-]+/', '_', $bucket) ?: 'route';

        return $bucket . ':' . $ip;
    }

    /**
     * @param array<string, string> $headers
     */
    private function tooManyRequests(HttpContext $ctx, array $headers): Response
    {
        $message = $this->translator->t('errors.common.rate_limited');

        if ($ctx->isApi()) {
            return Response::json(
                ResponseTemplates::error(new Error(ErrorCodes::RATE_LIMITED, $message)),
                429,
                $headers
            );
        }

        return Response::html(
            View::render('message', [
                'statusCode' => 429,
                'message' => $message,
                'actionUrl' => $this->url->url('home'),
                'actionTitle' => 'To Home',
            ]),
            429,
            $headers
        );
    }
}
