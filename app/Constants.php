<?php
declare(strict_types=1);

namespace App;

define("USER_ROLE_ID", 0);
define("HEAD_ROLE_ID", 1);
define("AUTHOR_ROLE_ID", 2);

final class Constants
{
    public const TOKEN_COOKIE = 'access_token';
    public const CSRF_COOKIE = 'csrf_token';
    public const LANG_COOKIE = 'preferred_language';

    public const LANG_QUERY = 'lang';

    public const LANG_HEADER = 'accept-language';
    public const CSRF_HEADER = 'x-csrf-token';
    public const REQUEST_ID_HEADER = 'x-request-id';

    public const CSRF_FIELD = '_token';
    
    public const TOKEN_IAT = 'token_iat';
    public const TOKEN_JTI = 'token_jti';
    public const TOKEN_EXP = 'token_exp';
    public const USER_ID_ATTR = 'user_id';
    public const VERIFIED_ATTR = 'is_verified';
    public const LANG_ATTR = 'lang';
    public const CSRF_ATTR = 'csrf';
    public const REQUEST_ID_ATTR = 'request_id';

    public const PROTECTED_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];
}