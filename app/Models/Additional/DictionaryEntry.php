<?php
declare(strict_types=1);

namespace App\Models\Additional;

use App\Models\BasicModel;
use DateTimeImmutable;

/**
 * Запись справочника (жанр / категория / тип) со всеми переводами.
 *
 * Список отдаёт только локализованный title; формам правки нужны все языки,
 * поэтому retrieve подмешивает translations: code => title.
 */
final readonly class DictionaryEntry extends BasicModel
{
    public function __construct(
        int $id,
        string $title,
        DateTimeImmutable $createdAt,
        ?DateTimeImmutable $deletedAt,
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
            translations: $translations
        );
    }

    public function toArray() : array
    {
        $parent = parent::toArray();
        return $parent + [
            'translations' => $this->translations,
        ];
    }
}
