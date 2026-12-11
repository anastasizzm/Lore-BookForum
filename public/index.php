<?php
declare(strict_types=1);

use Dotenv\Dotenv;

use App\Constants;
use App\Http\HttpException;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Kernel;
use App\Lib\Container;
use App\Lib\Logging\Logger;
use App\Lib\Logging\LogLevel;
use App\Lib\Logging\RequestContext;
use App\Lib\Logging\RequestId;
use App\Lib\Settings\Settings;
use App\Lib\View;

require __DIR__ . '/../vendor/autoload.php';

$settings = null;
$container = null;
$request = null;
$requestId = null;

try {
    $dotenv = Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->safeLoad();

    $config = require __DIR__ . '/../config/settings.php';

    $settings = new Settings($config);
    $container = new Container();
    require __DIR__ . '/../config/dependencies.php';
    View::configure($container);

    $router = new Router($container);
    $routeLoader = require __DIR__ . '/../config/routes.php';
    $endpointsLoader = require __DIR__ . '/../config/endpoints.php';
    $routeLoader($router);
    $endpointsLoader($router);

    $request = Request::fromGlobals();
    $requestId = RequestId::ensure($request);
    $kernel = new Kernel($router, $container, $settings);
    $kernel->handle($request)->send($request->method);
} catch (HttpException $e) {
    if ($container !== null) {
        try {
            $container->get(Logger::class)->log(
                $e->getStatus() >= 500 ? LogLevel::ERROR : LogLevel::WARNING,
                'HTTP exception',
                [
                    'status' => $e->getStatus(),
                    'error_code' => $e->getErrorCode(),
                    'message' => $e->getMessage(),
                    'request' => $request !== null
                        ? RequestContext::fromRequest($request, true)
                        : [],
                ]
            );
        } catch (\Throwable $loggingError) {
            error_log('[logger] ' . $loggingError::class . ': ' . $loggingError->getMessage());
        }
    } else {
        error_log('[http] ' . $e::class . ': ' . $e->getMessage());
    }

    $response = Response::json(['error' => $e->getMessage()], $e->getStatus());
    if ($requestId !== null) {
        $response = $response->withHeader(Constants::REQUEST_ID_HEADER, $requestId);
    }
    $response->send();
} catch (\Throwable $e) {
    if ($container !== null) {
        try {
            $container->get(Logger::class)->exception($e, LogLevel::CRITICAL, [
                'request' => $request !== null
                    ? RequestContext::fromRequest($request, true)
                    : [],
            ]);
        } catch (\Throwable $loggingError) {
            error_log('[unhandled] ' . $e::class . ': ' . $e->getMessage()
                . "\n" . $e->getTraceAsString());
            error_log('[logger] ' . $loggingError::class . ': ' . $loggingError->getMessage());
        }
    } else {
        error_log('[unhandled] ' . $e::class . ': ' . $e->getMessage()
            . "\n" . $e->getTraceAsString());
    }

    $response = Response::json(['error' => 'Internal Server Error'], 500);
    if ($requestId !== null) {
        $response = $response->withHeader(Constants::REQUEST_ID_HEADER, $requestId);
    }
    $response->send();
}
