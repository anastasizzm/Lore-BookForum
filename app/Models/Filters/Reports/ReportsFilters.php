<?php
declare(strict_types=1);

namespace App\Models\Filters\Reports;

use App\Extensions\Parsers\QueryParser;
use App\Models\Enums\ReportStatus;
use App\Models\Enums\ReportTarget;

final readonly class ReportsFilters
{
    public function __construct(
        public ?ReportStatus $status = null,
        public ?ReportTarget $targetType = null,
        public ?string $search = null,
    ) {}

    /** @param array<string, mixed> $q */
    public static function fromInput(array $q) : self
    {
        return new self(
            status: QueryParser::optionalEnum($q, 'status', ReportStatus::class),
            targetType: QueryParser::optionalEnum($q, 'type', ReportTarget::class),
            search: QueryParser::optionalString($q, 'q'),
        );
    }
}
