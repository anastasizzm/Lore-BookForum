<?php
declare(strict_types=1);

namespace App\Middleware;

use Throwable;

use App\Constants;
use App\Http\HttpContext;
use App\Http\Middleware;
use App\Http\Response;
use App\Lib\Logging\LogLevel;
use App\Lib\Logging\Logger;
use App\Lib\Logging\RequestContext;
use App\Lib\Logging\RequestId;
use App\Lib\Settings\LogSettings;

final class RequestLoggerMiddleware implements Middleware
{
    public function __construct(
        private readonly Logger $logger,
        private readonly LogSettings $settings,
    ) {}

    public function handle(HttpContext $ctx, callable $next): Response
    {
        $requestId = RequestId::ensure($ctx->request);
        $startedAt = hrtime(true);

        try {
            $response = $next($ctx);
        } catch (Throwable $e) {
            $this->logger->exception($e, LogLevel::ERROR, [
                'request' => RequestContext::from($ctx, true),
                'duration_ms' => $this->durationMs($startedAt),
            ]);

            throw $e;
        }

        if ($this->settings->logRequests) {
            $this->logger->info('request', RequestContext::from(
                $ctx,
                $this->settings->logRequestBody
            ) + [
                'status' => $response->status(),
                'duration_ms' => $this->durationMs($startedAt),
            ]);
        }

        return $response->withHeader(Constants::REQUEST_ID_HEADER, $requestId);
    }

    private function durationMs(int $startedAt): float
    {
        return round((hrtime(true) - $startedAt) / 1_000_000, 2);
    }
}
