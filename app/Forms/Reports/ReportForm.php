<?php
declare(strict_types=1);

namespace App\Forms\Reports;

use App\Forms\Form;

final readonly class ReportForm implements Form
{
    public function __construct(
        public string $targetType,
        public int $targetId,
        public string $reasonCode,
        public ?string $message,
    ) {}

    public static function fromInput(array $input) : self
    {
        $message = trim((string) ($input['message'] ?? ''));

        return new self(
            targetType: strtolower(trim((string) ($input['targetType'] ?? ''))),
            targetId: (int) ($input['targetId'] ?? 0),
            reasonCode: strtolower(trim((string) ($input['reasonCode'] ?? ''))),
            message: $message === '' ? null : $message,
        );
    }
}
