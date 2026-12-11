<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Lib\View;

use App\Http\HttpException;
use App\Http\Middleware;
use App\Http\HttpContext;
use App\Http\Response;
use App\Http\UrlGenerator;

use App\ErrorCodes;

use App\Models\Errors\Error;

use App\Exceptions\ValidationException;
use App\Extensions\ResponseTemplates;

use App\Lib\Logging\LogLevel;
use App\Lib\Logging\Logger;
use App\Lib\Logging\RequestContext;

use Throwable;

final class ExceptionMiddleware implements Middleware
{
    public function __construct(
        private readonly UrlGenerator $url,
        private readonly Logger $logger,
    ){}

    public function handle(HttpContext $ctx, callable $next): Response
    {
        try{
            return $next($ctx);
        }
        catch(HttpException $e){
            $this->logger->log(
                $e->getStatus() >= 500 ? LogLevel::ERROR : LogLevel::WARNING,
                'HTTP exception',
                [
                    'status' => $e->getStatus(),
                    'error_code' => $e->getErrorCode(),
                    'message' => $e->getMessage(),
                    'request' => RequestContext::from($ctx, true),
                ]
            );

            if ($ctx->isApi())
                return Response::json(ResponseTemplates::error($e->toError()), $e->getStatus());
            else return Response::html(View::render('message', ['statusCode' => $e->getStatus(), 'message' => $e->getMessage(), 'actionUrl' => $this->url->url('home'), 'actionTitle' => 'To Home']));
        }
        catch(ValidationException $e)
        {
            $this->logger->warning('Validation exception', [
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
                'request' => RequestContext::from($ctx, true),
            ]);

            if ($ctx->isApi())
                return Response::json(ResponseTemplates::error($e->toError()), 422);
            else return Response::html(View::render('message', [
                'statusCode' => 422, 
                'message' => 'Some validation errors occured',
                'innerMessages' => $e->toMessages()
            ]));
        }
        catch(Throwable $e) {
            $this->logger->exception($e, LogLevel::ERROR, [
                'request' => RequestContext::from($ctx, true),
            ]);
        
            if ($ctx->isApi())
                return Response::json(
                    ResponseTemplates::error(new Error(ErrorCodes::UNHANDLED_EX, 'Internal Server Error')),
                    500
                );
        
            return Response::html(View::render('message', [
                'statusCode' => 500,
                'message' => 'Internal Server Error',
                'actionUrl' => $this->url->url('home'),
                'actionTitle' => 'To Home',
            ]), 500);
        }
    }
}