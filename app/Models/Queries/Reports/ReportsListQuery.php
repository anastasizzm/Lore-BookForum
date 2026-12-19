<?php
declare(strict_types=1);

namespace App\Models\Queries\Reports;

use App\Models\Filters\Reports\ReportsFilters;
use App\Models\Queries\PaginationQuery;

final readonly class ReportsListQuery
{
    public function __construct(
        public PaginationQuery $pagination,
        public ReportsFilters $filters,
    ) {}

    /** @param array<string, mixed> $q */
    public static function fromInput(array $q) : self
    {
        return new self(
            pagination: PaginationQuery::fromInput($q),
            filters: ReportsFilters::fromInput($q),
        );
    }
}
