<?php
declare(strict_types=1);

namespace App\Repositories\Additional;

use App\Repositories\Repository;
use App\Extensions\ScriptBuilders\Additional\TypesScriptDirector;
use App\Lib\Data\Database;
use App\Lib\I18n\Translator;
use App\Models\Additional\DictionaryEntry;
use App\Models\BasicModel;
use App\Models\Enums\BasicModelSortBy;
use App\Models\Scripts\ScriptParam;
use App\Services\Configuration\UnitOfWork;
use PDO;

final class TypesRepository extends Repository
{
    private readonly TypesScriptDirector $director;

    public function __construct(
        private readonly Translator $translator,
        Database $db,
        private readonly UnitOfWork $uow
    ){
        parent::__construct($db);
        $this->director = new TypesScriptDirector();
    }

    public function getList(
        int $page,
        int $pageSize,
        BasicModelSortBy $sortBy,
        ?string $search = NULL,
    ) : array
    {
        $this->director->startTempFilter()
            ->addTypeSelectTemp($this->translator->locale(), $this->translator->fallback())
            ->addActiveTempFilter();

        if (!empty($search))
            $this->director->addSearchTempFilter($search);

        $this->director->addOrderTemp($sortBy)
            ->setExtraPaginationTemp($page, $pageSize);

        $data = $this->director->buildTempFilter();
        $stmt = $this->executeScript($data);
        
        $items = array_map(
            static fn(array $row) => BasicModel::fromRow($row),
            $stmt->fetchAll(),
        );

        return $items;
    }

    public function retrieve(int $typeId) : ?DictionaryEntry
    {
        $this->director->startTempFilter()
            ->addTypeSelectTemp($this->translator->locale(), $this->translator->fallback())
            ->addActiveTempFilter()
            ->addConcreteTempFilter($typeId)->setLimitTemp(1);

        $data = $this->director->buildTempFilter();
        $stmt = $this->executeScript($data);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return DictionaryEntry::fromRow($row, '', $this->getTranslations($typeId));
    }

    /** @return array<string, string> code => title */
    private function getTranslations(int $typeId) : array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT code, title FROM types_translations WHERE type_id = :id ORDER BY code'
        );
        $stmt->execute([':id' => $typeId]);

        $result = [];
        foreach ($stmt->fetchAll() as $row) {
            $result[(string) $row['code']] = (string) $row['title'];
        }

        return $result;
    }

    public function create(array $translations) : int
    {
        return $this->uow->transactional(function() use ($translations) {
            $id = (int)$this->execute('INSERT INTO types DEFAULT VALUES RETURNING id', [])->fetchColumn();
            $this->saveTranslations($id, $translations);
            return $id;
        });
    }

    public function update(int $id, array $translations) : bool
    {
        return $this->uow->transactional(function() use ($id, $translations) {
            $params = [':id' => ScriptParam::asInt($id)];
            $values = [];
            $codes = [];
            $i = 0;

            foreach ($translations as $code => $title) {
                $values[] = "(:id_{$i}, :code_{$i}, :title_{$i})";
                $params[":id_{$i}"] = ScriptParam::asInt($id);
                $params[":code_{$i}"] = ScriptParam::asStr((string)$code);
                $params[":title_{$i}"] = ScriptParam::asStr($title);
                $codes[] = ":code_{$i}";
                $i++;
            }

            $valuesSql = implode(', ', $values);
            $codesSql = empty($codes) ? 'NULL' : implode(', ', $codes);

            // Формируем CTE-запрос с блокировкой и проверкой существования
            $sql = "
                WITH locked AS (
                    SELECT id FROM types WHERE id = :id FOR UPDATE
                )
            ";

            if (!empty($valuesSql)) {
                $sql .= ",
                    upserted AS (
                    INSERT INTO types_translations (type_id, code, title) 
                    SELECT v.type_id::int, v.code::varchar, v.title::varchar
                    FROM (VALUES {$valuesSql}) AS v(type_id, code, title)
                    WHERE EXISTS (SELECT 1 FROM locked)
                    ON CONFLICT (type_id, code) DO UPDATE SET title = EXCLUDED.title
                ),
                deleted AS (
                    DELETE FROM types_translations 
                    WHERE type_id = :id AND code NOT IN ({$codesSql})
                      AND EXISTS (SELECT 1 FROM locked)
                )
                ";
            } else {
                $sql .= ",
                deleted AS (
                    DELETE FROM types_translations 
                    WHERE type_id = :id 
                      AND EXISTS (SELECT 1 FROM locked)
                )
                ";
            }

            $sql .= " SELECT 1 FROM locked";

            $exists = $this->execute($sql, $params)->fetchColumn();
            
            return $exists !== false;
        });
    }

    private function saveTranslations(int $id, array $translations) : void
    {
        if (empty($translations)) {
            return;
        }

        $values = [];
        $params = [];
        $i = 0;

        foreach ($translations as $code => $title) {
            $values[] = "(:id_{$i}, :code_{$i}, :title_{$i})";
            $params[":id_{$i}"] = ScriptParam::asInt($id);
            $params[":code_{$i}"] = ScriptParam::asStr((string)$code);
            $params[":title_{$i}"] = ScriptParam::asStr($title);
            $i++;
        }

        $sql = 'INSERT INTO types_translations (type_id, code, title) VALUES ' 
             . implode(', ', $values) 
             . ' ON CONFLICT (type_id, code) DO UPDATE SET title = EXCLUDED.title';

        $this->execute($sql, $params);
    }

    public function delete(int $id) : bool
    {
        $stmt = $this->execute('UPDATE types SET deleted_at = NOW() WHERE id = :id', [':id' => ScriptParam::asInt($id)]);
        return $stmt->rowCount() > 0;
    }
}