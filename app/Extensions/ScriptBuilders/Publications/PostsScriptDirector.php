<?php
declare(strict_types=1);

namespace App\Extensions\ScriptBuilders\Publications;

use App\Extensions\ScriptBuilders\ScriptBuilder;
use App\Extensions\ScriptBuilders\ScriptDirector;

use App\Models\Scripts\ScriptData;
use App\Models\Scripts\ScriptParam;

use App\Models\Enums\PostsSortBy;

final class PostsScriptDirector extends ScriptDirector
{
    public function __construct()
    {
        parent::__construct("comments");
    }

    public function getExistsScript(int $commentId) : ScriptData
    {
        $this->reset();
        $this->builder
            ->addSelect("1")
            ->addWhere("id = :commentId", [':commentId' => ScriptParam::asInt($commentId)]);
        return $this->build();
    }

    public function startTempFilter() : self
    {
        $this->startTemp('comments');
        $this->tempBuilder->addJoin('INNER JOIN publications ON publications.id = comments.publication_id');
        // Посты удалённых публикаций не должны появляться в лентах/профилях:
        // иначе карточка ведёт на страницу, которую политика чтения закрывает 403.
        $this->tempBuilder->addWhere('publications.is_active');
        return $this;
    }

    public function addPostSelectTemp() : self
    {
        if (!$this->isTempStarted()) $this->startTempFilter();
        $this->tempBuilder->addSelect("comments.id,\ncomments.content,\ncomments.creator_id,\ncomments.publication_id,\ncomments.created_at,\ncomments.deleted_at,\ncomments.likes_count,\ncomments.comments_count");
        return $this;
    }

    public function addConcreteTempFilter(int $commentId) : self
    {
        if (!$this->isTempStarted()) $this->startTempFilter();
        $this->tempBuilder->addWhere("comments.id = :commentId", [':commentId' => ScriptParam::asInt($commentId)]);
        return $this;
    }

    public function addParentTempFilter(?int $parentId) : self
    {
        if (!$this->isTempStarted()) $this->startTempFilter();
        if ($parentId === null) $this->tempBuilder->addWhere("comments.parent_id IS NULL");
        else $this->tempBuilder->addWhere("comments.parent_id = :parentId", [':parentId' => ScriptParam::asInt($parentId)]);
        return $this;
    }

    public function addSearchTempFilter(string $search) : self
    {
        if (!$this->isTempStarted()) $this->startTempFilter();
        $this->tempBuilder->addWhere("publications.title ILIKE :q", [':q' => ScriptParam::asStr('%' .$search . '%')]);
        return $this;
    }

    public function addCreatorTempFilter(int $creatorId) : self
    {
        if (!$this->isTempStarted()) $this->startTempFilter();
        $this->tempBuilder->addWhere("comments.creator_id = :creatorId", [':creatorId' => ScriptParam::asInt($creatorId)]);
        return $this;
    }

    public function addPublicationTempFilter(int $publicationId) : self
    {
        if (!$this->isTempStarted()) $this->startTempFilter();
        $this->tempBuilder->addWhere("comments.publication_id = :publicationId", [':publicationId' => ScriptParam::asInt($publicationId)]);
        return $this;
    }

    public function addActiveTempFilter(bool $includeTombstones = false) : self
    {
        if (!$this->isTempStarted()) $this->startTempFilter();
        if ($includeTombstones) {
            // Удалённый комментарий без ответов не нужен, но «надгробие»
            // с живыми ответами обязано вернуться, иначе тред исчезает.
            $this->tempBuilder->addWhere(
                "(comments.is_active OR EXISTS (
                    SELECT 1
                    FROM comments replies
                    WHERE replies.parent_id = comments.id
                      AND replies.is_active
                ))"
            );
        } else {
            $this->tempBuilder->addWhere("comments.is_active");
        }
        return $this;
    }

    public function addViewerTemp(int $viewerId) : self
    {
        if (!$this->isTempStarted()) $this->startTempFilter();
        $this->tempBuilder->addWhere(
            "(publications.status = 'public'
                OR publications.owner_id = :vs_userId
                OR EXISTS (
                    SELECT 1
                    FROM roles_users ru
                    INNER JOIN roles_permissions rp
                            ON rp.role_id = ru.role_id
                            AND rp.publication_id IS NOT DISTINCT FROM ru.publication_id
                    WHERE ru.user_id = :vs_userId
                    AND ru.is_valid
                    AND ru.publication_id = publications.id
                    AND rp.pub_read
                ))",
            [':vs_userId' => ScriptParam::asInt($viewerId)],
        );
        return $this;
    }

    public function addOrderTemp(PostsSortBy $sort)
    {
        if (!$this->isTempStarted()) $this->startTempFilter();
        $order = match($sort){
            PostsSortBy::Popularity => 'comments.likes_count DESC, comments.comments_count DESC',
            PostsSortBy::Newest => 'comments.created_at DESC',
        };
        $this->tempBuilder->setOrder($order);
        return $this;
    }

    public function addIncludesTemp(array $includeObjects) : self
    {
        if (!$this->isTempStarted()) $this->startTempFilter();
        foreach($includeObjects as $prop)
        {
            $prop = strtolower($prop);
            switch($prop)
            {
                case 'creator':
                    $this->tempBuilder->addJoin('INNER JOIN users ON users.id = comments.creator_id')
                        ->addJoin('INNER JOIN profiles ON profiles.user_id = users.id')
                        ->addSelect("users.id as u_id,\nusers.username as u_username")
                        ->addSelect("profiles.name as u_name,\nprofiles.surname as u_surname,\nprofiles.avatar as u_avatar");
                    break;
                
                case 'publication':
                    $this->tempBuilder->addSelect("publications.id as pub_id,\npublications.title as pub_title,\npublications.icon_id as pub_icon_id,\npublications.created_at as pub_created_at");
                    break;
                default:
                    $this->handleFallbackIncluding($prop);
                    break;
            }
        }

        return $this;
    }

    public function buildTempFilter() : ScriptData
    {
        return $this->buildTemp();
    }
}