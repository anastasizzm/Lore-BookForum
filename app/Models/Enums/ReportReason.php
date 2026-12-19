<?php
declare(strict_types=1);

namespace App\Models\Enums;

enum ReportReason : string
{
    case Spam = 'spam';
    case Harassment = 'harassment';
    case Impersonation = 'impersonation';
    case Hate = 'hate';
    case Explicit = 'explicit';
    case Misinformation = 'misinformation';
    case Copyright = 'copyright';
    case Inappropriate = 'inappropriate';
    case Misleading = 'misleading';
    case Other = 'other';

    /** @return list<self> */
    public static function allowedFor(ReportTarget $target) : array
    {
        return match ($target) {
            ReportTarget::User => [
                self::Spam,
                self::Harassment,
                self::Impersonation,
                self::Other,
            ],
            ReportTarget::Post => [
                self::Spam,
                self::Harassment,
                self::Hate,
                self::Explicit,
                self::Misinformation,
                self::Other,
            ],
            ReportTarget::Publication => [
                self::Spam,
                self::Copyright,
                self::Inappropriate,
                self::Misleading,
                self::Other,
            ],
        };
    }

    public static function isAllowed(ReportTarget $target, string $code) : bool
    {
        foreach (self::allowedFor($target) as $reason) {
            if ($reason->value === $code) return true;
        }
        return false;
    }
}
