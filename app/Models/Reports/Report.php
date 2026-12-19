<?php
declare(strict_types=1);

namespace App\Models\Reports;

use DateTimeImmutable;

use App\Models\Enums\ReportStatus;
use App\Models\Enums\ReportTarget;
use App\Models\RowModel;

final readonly class Report extends RowModel
{
    public function __construct(
        public int $id,
        public int $reporterId,
        public ReportTarget $targetType,
        public ?int $targetUserId,
        public ?int $targetPostId,
        public ?int $targetPublicationId,
        public string $reasonCode,
        public ?string $message,
        public ReportStatus $status,
        public DateTimeImmutable $createdAt,
        public ?DateTimeImmutable $resolvedAt,
        public ?int $resolvedBy,
    ) {}

    public function targetId() : int
    {
        return (int) ($this->targetUserId ?? $this->targetPostId ?? $this->targetPublicationId ?? 0);
    }

    public static function fromRow(array $row, string $prefix = '') : self
    {
        return new self(
            id: self::int($row, $prefix . 'id'),
            reporterId: self::int($row, $prefix . 'reporter_id'),
            targetType: self::enum($row, $prefix . 'target_type', ReportTarget::class),
            targetUserId: self::intN($row, $prefix . 'target_user_id'),
            targetPostId: self::intN($row, $prefix . 'target_post_id'),
            targetPublicationId: self::intN($row, $prefix . 'target_publication_id'),
            reasonCode: self::str($row, $prefix . 'reason_code'),
            message: self::strN($row, $prefix . 'message'),
            status: self::enum($row, $prefix . 'status', ReportStatus::class),
            createdAt: self::dt($row, $prefix . 'created_at'),
            resolvedAt: self::dtN($row, $prefix . 'resolved_at'),
            resolvedBy: self::intN($row, $prefix . 'resolved_by'),
        );
    }

    public function toArray() : array
    {
        return [
            'id' => $this->id,
            'reporterId' => $this->reporterId,
            'targetType' => $this->targetType,
            'targetId' => $this->targetId(),
            'targetUserId' => $this->targetUserId,
            'targetPostId' => $this->targetPostId,
            'targetPublicationId' => $this->targetPublicationId,
            'reasonCode' => $this->reasonCode,
            'message' => $this->message,
            'status' => $this->status,
            'createdAt' => $this->createdAt,
            'resolvedAt' => $this->resolvedAt,
            'resolvedBy' => $this->resolvedBy,
        ];
    }
}
