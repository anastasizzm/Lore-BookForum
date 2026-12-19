<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Http\Response;
use App\Lib\View;

use App\Models\Errors\Error;
use App\Models\UserContext\WithContext;
use JsonSerializable;

use App\Extensions\ResponseTemplates;

abstract class Controller
{
    // WEB
    protected function render(string $template, array $data = [], int $statusCode = 200) : Response
    {
        return Response::html(View::render($template, $data), $statusCode);
    } 

    protected function renderNotFound(?string $actionUrl = null, ?string $actionTitle = null)
    {
        return $this->render('message', ['statusCode' => 404, 'message' => 'Not Found', 'actionUrl' => $actionUrl, 'actionTitle' => $actionTitle], 404);
    }

    protected function renderForbid(?string $actionUrl = null, ?string $actionTitle = null)
    {
        return $this->render('message', ['statusCode' => 403, 'message' => 'You dont have access to this', 'actionUrl' => $actionUrl, 'actionTitle' => $actionTitle], 403);
    }

    protected function renderUnauthorized(?string $actionUrl = null, ?string $actionTitle = null)
    {
        return $this->render('message', ['statusCode' => 401, 'message' => 'Please authenticate first', 'actionUrl' => $actionUrl, 'actionTitle' => $actionTitle], 401);
    }

    /**
     * Accept only an internal absolute path ("/books/1?page=2"), never a full
     * URL, protocol-relative URL ("//evil"), backslashes, control chars or
     * their percent-encoded variants.
     */
    protected function internalRedirect(?string $redirect, string $fallback): string
    {
        if ($redirect === null) return $fallback;

        $redirect = trim($redirect);
        if ($redirect === '' || $redirect[0] !== '/') return $fallback;
        if (str_starts_with($redirect, '//')) return $fallback;

        // Decode once before checking: %2f%2f, %5c and %0d%0a must not become
        // a protocol-relative path, a Windows separator or header injection.
        $decoded = rawurldecode($redirect);
        if ($decoded === '' || $decoded[0] !== '/') return $fallback;
        if (str_starts_with($decoded, '//')) return $fallback;
        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $decoded)) return $fallback;

        $parts = parse_url($redirect);
        if ($parts === false) return $fallback;

        foreach (['scheme', 'host', 'user', 'pass'] as $key) {
            if (isset($parts[$key])) return $fallback;
        }

        $path = $parts['path'] ?? '';
        if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//')) return $fallback;

        $decodedPath = rawurldecode($path);
        if ($decodedPath === '' || $decodedPath[0] !== '/' || str_starts_with($decodedPath, '//')) {
            return $fallback;
        }
        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $decodedPath)) return $fallback;

        // Auth/API pages are not useful post-login destinations and can loop.
        if ($path === '/auth' || str_starts_with($path, '/auth/')) return $fallback;
        if ($path === '/api' || str_starts_with($path, '/api/')) return $fallback;

        return $redirect;
    }


    // JSON
    protected function jsonError(Error $error, int $statusCode) : Response
    {
        return Response::json(ResponseTemplates::error($error), $statusCode);
    }

    protected function jsonList(array $items, array $meta = [], int $statusCode = 200) : Response
    {
        $list = array_map(
                [self::class, 'serializeItem'],
                is_array($items) ? $items : iterator_to_array($items),
            );
        return Response::json(ResponseTemplates::list($list, $meta), $statusCode);
    }

    private static function serializeItem(mixed $item): mixed
    {
        if(is_array($item)){
            return $item;
        }

        if ($item instanceof WithContext) {
            return $item->toArray();
        }

        if ($item instanceof JsonSerializable) {
            return $item->jsonSerialize();
        }

        if (method_exists($item, 'toArray')) {
            return $item->toArray();
        }

        return $item;
    }   

    protected function jsonObject(object|array $obj, int $statusCode = 200) : Response
    {
        $item = self::serializeItem($obj);
        return Response::json(ResponseTemplates::object($item), $statusCode);
    }

    protected function jsonCreatedId(mixed $id, int $statusCode = 201) : Response
    {
        return Response::json(['createdId' => $id], $statusCode);
    }

    protected function jsonEmpty(int $statusCode = 200) : Response
    {
        return Response::json((object)[], $statusCode);
    }
}