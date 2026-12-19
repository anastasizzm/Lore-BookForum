<?php
declare(strict_types=1);

namespace App\Models\Enums;

enum ReportTarget : string
{
    case User = 'user';
    case Post = 'post';
    case Publication = 'publication';
}
