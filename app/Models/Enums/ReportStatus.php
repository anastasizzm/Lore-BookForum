<?php
declare(strict_types=1);

namespace App\Models\Enums;

enum ReportStatus : string
{
    case Open = 'open';
    case Solved = 'solved';
    case Discarded = 'discarded';
}
