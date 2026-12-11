<?php
declare(strict_types=1);

namespace App\Models\Additional;

use App\Models\BasicModel;
use DateTimeImmutable;

final readonly class UserRole extends BasicModel
{
    public function __construct(
        int $id,
        string $title,
        DateTimeImmutable $createdAt,
        ?DateTimeImmutable $deletedAt,
        public string $color,
        public bool $isSystem,
        public bool $isPublic,
        public array $translations = []
    ){
        parent::__construct($id, $title, $createdAt, $deletedAt);
    }

    public static function fromRow(array $row, string $prefix = '', array $translations = []) : self
    {
        $parent = parent::fromRow($row, $prefix);
        return new self(
            id: $parent->id,
            title: $parent->title,
            createdAt: $parent->createdAt,
            deletedAt: $parent->deletedAt,
            color: self::str($row, $prefix . 'color'),
            isSystem: self::bool($row, $prefix . 'is_system'),
            isPublic: self::bool($row, $prefix . 'is_public'),
            translations: $translations
        );
    }

    public function toArray() : array
    {
        $parent = parent::toArray();
        return $parent + [
            'color' => $this->color,
            'isSystem' => $this->isSystem,
            'isPublic' => $this->isPublic,
            'translations' => $this->translations,
        ];
    }
}