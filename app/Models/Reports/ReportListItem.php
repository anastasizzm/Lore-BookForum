<?php
declare(strict_types=1);

namespace App\Models\Reports;

use DateTimeImmutable;

use App\Models\Enums\ReportStatus;
use App\Models\Enums\ReportTarget;
use App\Models\RowModel;

final readonly class ReportListItem extends RowModel
{
    public function __construct(
        public int $id,
        public int $reporterId,
        public string $reporterName,
        public ReportTarget $targetType,
        public int $targetId,
        public string $targetTitle,
        public string $targetSubtitle,
        public string $reasonCode,
        public ?string $message,
        public ReportStatus $status,
        public DateTimeImmutable $createdAt,
    ) {}

    public static function fromRow(array $row, string $prefix = '') : self
    {
        return new self(
            id: self::int($row, $prefix . 'id'),
            reporterId: self::int($row, $prefix . 'reporter_id'),
            reporterName: self::str($row, $prefix . 'reporter_name'),
            targetType: self::enum($row, $prefix . 'target_type', ReportTarget::class),
            targetId: self::int($row, $prefix . 'target_id'),
            targetTitle: self::str($row, $prefix . 'target_title'),
            targetSubtitle: self::str($row, $prefix . 'target_subtitle'),
            reasonCode: self::str($row, $prefix . 'reason_code'),
            message: self::strN($row, $prefix . 'message'),
            status: self::enum($row, $prefix . 'status', ReportStatus::class),
            createdAt: self::dt($row, $prefix . 'created_at'),
        );
    }

    public function toArray() : array
    {
        return [
            'id' => $this->id,
            'reporterId' => $this->reporterId,
            'reporterName' => $this->reporterName,
            'targetType' => $this->targetType,
            'targetId' => $this->targetId,
            'targetTitle' => $this->targetTitle,
            'targetSubtitle' => $this->targetSubtitle,
            'reasonCode' => $this->reasonCode,
            'message' => $this->message,
            'status' => $this->status,
            'createdAt' => $this->createdAt,
        ];
    }
}
