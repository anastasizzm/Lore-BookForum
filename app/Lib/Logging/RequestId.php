<?php
declare(strict_types=1);

namespace App\Lib\Logging;

use App\Constants;
use App\Http\Request;

final class RequestId
{
    public static function ensure(Request $request): string
    {
        $existing = $request->getAttribute(Constants::REQUEST_ID_ATTR);

        if (is_string($existing) && $existing !== '') {
            return $existing;
        }

        $provided = $request->getHeader(Constants::REQUEST_ID_HEADER);
        $id = is_string($provided)
            && $provided !== ''
            && preg_match('/^[A-Za-z0-9._-]{1,64}$/', $provided) === 1
            ? $provided
            : bin2hex(random_bytes(8));

        $request->setAttribute(Constants::REQUEST_ID_ATTR, $id);

        return $id;
    }
}
