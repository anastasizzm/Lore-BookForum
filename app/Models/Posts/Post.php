<?php
declare(strict_types=1);

namespace App\Models\Posts;

use DateTimeImmutable;
use App\Models\Users\UserShortData;
use App\Models\Dto;
use App\Models\Publications\PublicationShort;

final readonly class Post extends Dto
{
    public function __construct(
        public int $id,
        public string $content,
        public int $likesCount,
        public int $commentsCount,
        private int $creatorId,
        private int $publicationId,
        public DateTimeImmutable $createdAt,
        public ?DateTimeImmutable $deletedAt,
        public ?UserShortData $creator = null,
        public ?PublicationShort $publication = null,
    ) {}

    public function id() : mixed { return $this->id; }

    public static function fromRow(array $row, string $prefix = '') : self
    {
        $u = UserShortData::ROW_PREFIX;
        $p = PublicationShort::ROW_PREFIX;

        return new self(
            id: self::int($row, $prefix . 'id'),
            content: self::str($row, $prefix . 'content'),
            createdAt: self::dt($row, $prefix . 'created_at'),
            deletedAt: self::dtN($row, $prefix . 'deleted_at'),
            likesCount: self::int($row, $prefix . 'likes_count'),
            commentsCount: self::int($row, $prefix . 'comments_count'),
            publicationId: self::int($row, $prefix . 'publication_id'),
            creatorId: self::int($row, $prefix . 'creator_id'),
            creator: self::hasGroup($row, $u, 'id')
                ? UserShortData::fromRow($row, $u) : null,
            publication: self::hasGroup($row, $p, 'id')
                ? PublicationShort::fromRow($row, $p) : null
        );
    }

    public function getCreatorId() : int {return $this->creatorId;}
    public function getPublicationId() : int {return $this->publicationId;}

    public function toArray() : array
    {
        $deleted = $this->deletedAt !== null;

        return [
            'id' => $this->id,
            // У удалённого комментария текст не отдаём даже автору:
            // клиент рисует локализованную заглушку.
            'content' => $deleted ? '' : $this->content,
            'likesCount' => $this->likesCount,
            'commentsCount' => $this->commentsCount,
            'creatorId' => $this->creatorId,
            'publicationId' => $this->publicationId,
            'createdAt' => $this->createdAt,
            'deletedAt' => $this->deletedAt,
            'isDeleted' => $deleted,
            'creator' => $this->creator,
            'publication' => $this->publication,
        ];
    }

    public function isActive() : bool { return $this->deletedAt === NULL; }
}