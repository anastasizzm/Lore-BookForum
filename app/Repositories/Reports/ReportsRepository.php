<?php
declare(strict_types=1);

namespace App\Repositories\Reports;

use App\Models\Enums\ReportTarget;
use App\Models\Queries\Reports\ReportsListQuery;
use App\Models\Reports\Report;
use App\Models\Reports\ReportListItem;
use App\Models\Scripts\ScriptParam;
use App\Repositories\Repository;
use PDO;

final class ReportsRepository extends Repository
{
    /** @return ReportListItem[] */
    public function getList(ReportsListQuery $query) : array
    {
        $where = [];
        $params = [];

        $filters = $query->filters;

        if ($filters->status !== null) {
            $where[] = 'r.status = :status';
            $params[':status'] = ScriptParam::asStr($filters->status->value);
        }

        if ($filters->targetType !== null) {
            $where[] = 'r.target_type = :targetType';
            $params[':targetType'] = ScriptParam::asStr($filters->targetType->value);
        }

        if ($filters->search !== null && $filters->search !== '') {
            $where[] = "CONCAT_WS(' ',
                tu.username, tp.name, tp.surname,
                cu.username, cp.name, cp.surname,
                c.content, pub.title, ru.username
            ) ILIKE :q";
            $params[':q'] = ScriptParam::asStr('%' . $filters->search . '%');
        }

        $page = $query->pagination->page();
        $pageSize = $query->pagination->pageSize();

        $sql = "
            SELECT
                r.id,
                r.reporter_id,
                COALESCE(NULLIF(TRIM(COALESCE(rp.name, '') || ' ' || COALESCE(rp.surname, '')), ''), ru.username, '') AS reporter_name,
                r.target_type,
                COALESCE(r.target_user_id, r.target_post_id, r.target_publication_id) AS target_id,
                CASE r.target_type
                    WHEN 'user' THEN COALESCE(NULLIF(TRIM(COALESCE(tp.name, '') || ' ' || COALESCE(tp.surname, '')), ''), tu.username, '')
                    WHEN 'post' THEN COALESCE(NULLIF(TRIM(COALESCE(cp.name, '') || ' ' || COALESCE(cp.surname, '')), ''), cu.username, '')
                    WHEN 'publication' THEN COALESCE(pub.title, '')
                END AS target_title,
                CASE r.target_type
                    WHEN 'user' THEN COALESCE(tu.username, '')
                    WHEN 'post' THEN COALESCE(c.content, '')
                    WHEN 'publication' THEN COALESCE(NULLIF(TRIM(COALESCE(op.name, '') || ' ' || COALESCE(op.surname, '')), ''), ou.username, '')
                END AS target_subtitle,
                r.reason_code,
                r.message,
                r.status,
                r.created_at
            FROM reports r
            LEFT JOIN users ru ON ru.id = r.reporter_id
            LEFT JOIN profiles rp ON rp.user_id = ru.id
            LEFT JOIN users tu ON tu.id = r.target_user_id
            LEFT JOIN profiles tp ON tp.user_id = tu.id
            LEFT JOIN comments c ON c.id = r.target_post_id
            LEFT JOIN users cu ON cu.id = c.creator_id
            LEFT JOIN profiles cp ON cp.user_id = cu.id
            LEFT JOIN publications pub ON pub.id = r.target_publication_id
            LEFT JOIN users ou ON ou.id = pub.owner_id
            LEFT JOIN profiles op ON op.user_id = ou.id
            " . ($where === [] ? '' : 'WHERE ' . implode(' AND ', $where)) . "
            ORDER BY r.created_at DESC, r.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $params[':limit'] = ScriptParam::asInt($pageSize + 1);
        $params[':offset'] = ScriptParam::asInt(($page - 1) * $pageSize);

        $stmt = $this->execute($sql, $params);
        return array_map(
            static fn(array $row) => ReportListItem::fromRow($row),
            $stmt->fetchAll(PDO::FETCH_ASSOC),
        );
    }

    public function getById(int $reportId, bool $forUpdate = false) : ?Report
    {
        $sql = 'SELECT * FROM reports WHERE id = :id LIMIT 1' . ($forUpdate ? ' FOR UPDATE' : '');
        $stmt = $this->execute(
            $sql,
            [':id' => ScriptParam::asInt($reportId)],
        );
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : Report::fromRow($row);
    }

    /**
     * @return array{id:int, owner_id:int, title:string, is_active:bool}|null
     */
    public function getTarget(ReportTarget $target, int $targetId) : ?array
    {
        $sql = match ($target) {
            ReportTarget::User => "
                SELECT u.id,
                       u.id AS owner_id,
                       COALESCE(NULLIF(TRIM(COALESCE(p.name, '') || ' ' || COALESCE(p.surname, '')), ''), u.username) AS title,
                       u.is_active,
                       u.is_blocked
                FROM users u
                LEFT JOIN profiles p ON p.user_id = u.id
                WHERE u.id = :id
                LIMIT 1",
            ReportTarget::Post => "
                SELECT c.id,
                       c.creator_id AS owner_id,
                       COALESCE(NULLIF(TRIM(COALESCE(p.name, '') || ' ' || COALESCE(p.surname, '')), ''), u.username, '') AS title,
                       c.is_active
                FROM comments c
                LEFT JOIN users u ON u.id = c.creator_id
                LEFT JOIN profiles p ON p.user_id = u.id
                WHERE c.id = :id
                LIMIT 1",
            ReportTarget::Publication => "
                SELECT pub.id,
                       pub.owner_id,
                       pub.title,
                       pub.is_active
                FROM publications pub
                WHERE pub.id = :id
                LIMIT 1",
        };

        $stmt = $this->execute($sql, [':id' => ScriptParam::asInt($targetId)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function hasOpenReport(int $reporterId, ReportTarget $target, int $targetId) : bool
    {
        $column = match ($target) {
            ReportTarget::User => 'target_user_id',
            ReportTarget::Post => 'target_post_id',
            ReportTarget::Publication => 'target_publication_id',
        };

        $stmt = $this->execute(
            "SELECT 1 FROM reports
             WHERE reporter_id = :reporterId
               AND target_type = :targetType
               AND {$column} = :targetId
               AND status = 'open'
             LIMIT 1",
            [
                ':reporterId' => ScriptParam::asInt($reporterId),
                ':targetType' => ScriptParam::asStr($target->value),
                ':targetId' => ScriptParam::asInt($targetId),
            ],
        );

        return $stmt->fetchColumn() !== false;
    }

    public function create(
        int $reporterId,
        ReportTarget $target,
        int $targetId,
        string $reasonCode,
        ?string $message,
    ) : int {
        $columns = match ($target) {
            ReportTarget::User => 'target_user_id',
            ReportTarget::Post => 'target_post_id',
            ReportTarget::Publication => 'target_publication_id',
        };

        $sql = "INSERT INTO reports
                    (reporter_id, target_type, {$columns}, reason_code, message)
                VALUES
                    (:reporterId, :targetType, :targetId, :reasonCode, :message)
                RETURNING id";

        $stmt = $this->execute($sql, [
            ':reporterId' => ScriptParam::asInt($reporterId),
            ':targetType' => ScriptParam::asStr($target->value),
            ':targetId' => ScriptParam::asInt($targetId),
            ':reasonCode' => ScriptParam::asStr($reasonCode),
            ':message' => $message === null ? ScriptParam::asNull(null) : ScriptParam::asStr($message),
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function resolveTarget(ReportTarget $target, int $targetId, int $adminId) : int
    {
        $column = match ($target) {
            ReportTarget::User => 'target_user_id',
            ReportTarget::Post => 'target_post_id',
            ReportTarget::Publication => 'target_publication_id',
        };

        $stmt = $this->execute(
            "UPDATE reports
             SET status = 'solved', resolved_at = NOW(), resolved_by = :adminId
             WHERE status = 'open'
               AND target_type = :targetType
               AND {$column} = :targetId",
            [
                ':adminId' => ScriptParam::asInt($adminId),
                ':targetType' => ScriptParam::asStr($target->value),
                ':targetId' => ScriptParam::asInt($targetId),
            ],
        );

        return $stmt->rowCount();
    }

    public function lockTarget(ReportTarget $target, int $targetId) : void
    {
        $this->execute(
            'SELECT pg_advisory_xact_lock(hashtextextended(:key, 0))',
            [':key' => ScriptParam::asStr($target->value . ':' . $targetId)],
        )->fetchColumn();
    }

    public function deletePublication(int $publicationId) : bool
    {
        $stmt = $this->execute(
            "UPDATE publications
             SET deleted_at = NOW()
             WHERE id = :id AND is_active
             RETURNING id",
            [':id' => ScriptParam::asInt($publicationId)],
        );

        return $stmt->fetchColumn() !== false;
    }

    public function discard(int $reportId, int $adminId) : bool
    {        $stmt = $this->execute(
            "UPDATE reports
             SET status = 'discarded', resolved_at = NOW(), resolved_by = :adminId
             WHERE id = :id AND status = 'open'
             RETURNING id",
            [
                ':id' => ScriptParam::asInt($reportId),
                ':adminId' => ScriptParam::asInt($adminId),
            ],
        );

        return $stmt->fetchColumn() !== false;
    }
}
