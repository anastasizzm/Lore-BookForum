<?php
declare(strict_types=1);

namespace App\Repositories\Users;

use App\Models\Auth\AuthCredits;
use App\Models\Auth\AccountCredits;
use App\Models\Users\UserContext;
use App\Models\Users\UserData;
use App\Models\Users\UserShortData;
use App\Models\Criterias\Users\UsersCriteria;
use App\Extensions\ScriptBuilders\Users\UsersScriptDirector;
use App\Models\Scripts\ScriptParam;

use App\Repositories\Repository;
use App\Lib\Settings\Settings;
use App\Lib\Data\Database;

use PDO;

final class UsersRepository extends Repository
{
    public function __construct(
        Database $db, 
        private readonly Settings $settings,
        private readonly UsersScriptDirector $director){
        parent::__construct($db);
    }

    public function getList(UsersCriteria $criteria) : array 
    {
        $this->director->startTempFilter()
            ->addActiveTempFilter();
        $this->addSelect($criteria->classType);
        $this->director->addBlockTempFilter(false);

        if (!empty($criteria->search))
            $this->director->addSearchTempFilter($criteria->search);

        $this->director->addOrderTemp($criteria->sortBy)
            ->setExtraPaginationTemp($criteria->page, $criteria->pageSize);

        $data = $this->director->buildTempFilter();
        $stmt = $this->executeScript($data);

        $items = array_map(
            static fn(array $row) => $criteria->classType::fromRow($row),
            $stmt->fetchAll(),
        );

        return $items;
    }

    protected function addSelect(string $className) : void
    {
        switch($className)
        {
            case UserShortData::class:
                $this->director->addUserShortSelectTemp();
                break;
            case UserData::class:
                $this->director->addUserSelectTemp();
                break;
        }
    }

    public function getAuthCredits(string $login) : ?AuthCredits
    {
        $stmt = $this->pdo()->prepare(
            'SELECT id, pass_hash, is_blocked, is_verified, username
            FROM users
            WHERE (email = :email OR LOWER(username) = :username)
            AND is_active
            LIMIT 1'
        );
        $stmt->execute([':email' => $login, ':username' => $login]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : AuthCredits::fromRow($row);
    }

    public function getAccountCredits(int $userId) : ?AccountCredits 
    {
        $stmt = $this->pdo()->prepare(
            'SELECT id, email, username FROM users WHERE id = :userId AND is_active LIMIT 1'
        );
        $stmt->execute([':userId' => $userId]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : AccountCredits::fromRow($row);
    }

    public function identifyByEmail(string $email) : ?int
    {
        $stmt = $this->pdo()->prepare(
            'SELECT id FROM users WHERE lower(email) = lower(:email) AND is_active LIMIT 1'
        );
        $stmt->execute([':email' => $email]);

        $id = $stmt->fetchColumn();
        return $id === false ? null : (int)$id;
    }

    public function identifyByLogin(string $login) : ?int 
    {
        $stmt = $this->pdo()->prepare(
            'SELECT id FROM users WHERE (email = :email OR LOWER(username) = :username) AND is_active LIMIT 1'
        );
        $stmt->execute([':email' => $login, ':username' => $login]);

        $id = $stmt->fetchColumn();
        return $id === false ? null : (int)$id;
    }

    public function exists(int $id) : bool
    {
        $stmt = $this->pdo()->prepare('SELECT 1 FROM users WHERE id = :id AND is_active LIMIT 1');
        $stmt->execute([':id' => $id]);

        return (bool)$stmt->fetchColumn();
    }

    public function create($username, $email, $passHash) : int
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO users (username, email, pass_hash)
             VALUES (:username, :email, :passHash)
             RETURNING id'
        );

        $stmt->execute([':username' => $username, ':email' => $email, ':passHash' => $passHash]);

        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new \RuntimeException('No instance created');
        }
        
        return (int)$id;
    }

    public function block(int $userId) : bool 
    {
        $sql = "UPDATE users SET is_blocked = true WHERE id = :userId AND is_blocked = false RETURNING id";
        $stmt = $this->execute($sql, [':userId' => ScriptParam::asInt($userId)]);

        return $stmt->fetchColumn() !== false;
    }

    public function unblock(int $userId) : bool 
    {
        $sql = "UPDATE users SET is_blocked = false WHERE id = :userId AND is_blocked = true RETURNING id";
        $stmt = $this->execute($sql, [':userId' => ScriptParam::asInt($userId)]);

        return $stmt->fetchColumn() !== false;
    }

    public function createProfile(int $userId, string $name, string $surname, string $bio) : void
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO profiles (user_id, name, surname, bio)
            VALUES (:userId, :name, :surname, :bio)'
        );

        $stmt->execute([':userId' => $userId, ':name' => $name, ':surname' => $surname, ':bio' => $bio]);
    }

    public function initRules(int $userId) : void 
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO roles_users (user_id, role_id, granted_by_id)
            VALUES (:userId, :roleId, :granter)'
        );

        $stmt->execute([':userId' => $userId, ':roleId' => $this->settings->defaultRoleId, ':granter' => $userId]);
    }

    public function checkVerified(int $id) : bool 
    {
        $stmt = $this->pdo()->prepare(
            'SELECT id FROM users WHERE is_verified = true AND is_active AND id = :userId'
        );
        $stmt->execute([':userId' => $id]);

        return $stmt->fetchColumn() !== false;
    }

    public function markEmailVerified(int $id): bool
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE users
            SET is_verified = true
            WHERE id = :id
            AND is_active
            AND is_verified = false
            RETURNING id'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->fetchColumn() !== false;
    }

    public function unmarkEmailVerified(int $id): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE users SET is_verified = false
            WHERE id = :id AND is_active'
        );
        $stmt->execute([':id' => $id]);
    }

    public function loadContext(int $userId) : ?UserContext
    {
        $stmt = $this->pdo()->prepare(
            'SELECT 
                u.id, 
                u.username, 
                p.name, 
                p.surname, 
                p.avatar
            FROM users u
            INNER JOIN profiles p ON p.user_id = u.id
            WHERE u.id = :userId AND is_active'
        );
        $stmt->execute([':userId' => $userId]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : UserContext::fromRow($row);
    }

    public function retrieve(int $userId) : ?UserData
    {
        $sql = "
            SELECT
                u.id,
                u.username,
                u.created_at,
                u.email,
                p.name,
                p.surname,
                p.bio,
                p.avatar
            FROM users u
            INNER JOIN profiles p ON p.user_id = u.id
            WHERE u.id = :userId
            AND is_active
            LIMIT 1
        ";

        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute([':userId' => $userId]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : UserData::fromRow($row);
    }

    public function changeCredits(int $userId, string $email, string $username) : void 
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE users SET email = :email, username = :username
            WHERE id = :userId AND is_active'
        );

        $stmt->execute([':userId' => $userId, ':email' => $email, ':username' => $username]);
    }

    public function changePassword(int $userId, string $passHash) : bool
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE users SET pass_hash = :passHash
            WHERE id = :userId AND is_active
            RETURNING id'
        );

        $stmt->execute([':userId' => $userId, ':passHash' => $passHash]);

        return $stmt->fetchColumn() !== false;
    }

    public function editProfile(
        int $userId,
        string $name,
        string $surname,
        string $bio,
        string $avatar,
    ) : void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE profiles SET name = :name, surname = :surname, bio = :bio, avatar = :avatar
            WHERE user_id = :userIdOuter AND EXISTS (SELECT 1 FROM users WHERE id = :userIdInner AND is_active)'
        );

        $stmt->execute([':userIdOuter' => $userId, ':userIdInner' => $userId, ':name' => $name, ':surname' => $surname, ':bio' => $bio, ':avatar' => $avatar]);
    }
}