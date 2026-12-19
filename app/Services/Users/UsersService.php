<?php
declare(strict_types=1);

namespace App\Services\Users;

use App\Cache\User\UserContextCache;
use App\Services\Auth\TokenResetService;

use App\Forms\Users\ProfileForm;
use App\Attributes\Inject;
use App\Lib\I18n\Translator;

use App\Services\Configuration\UnitOfWork;
use App\Validators\Users\ProfileFormValidator;

use App\Models\PaginatedList;
use App\Models\Queries\Users\UsersListQuery;
use App\Models\Enums\ServiceType;
use App\Models\Access\Permissions\RulesCombination;
use App\Models\Users\UserContext;
use App\Models\Users\UserData;
use App\Models\Users\UserShortData;
use App\Repositories\Users\UsersRepository;
use App\Repositories\RuleProviders\Common\CommonRuleProvider;
use App\Exceptions\Translators\UserExceptionTranslator;
use App\Exceptions\NotFoundException;
use App\Factories\CriteriasFactory;
use App\ErrorCodes;
use Throwable;
use PDO;

final class UsersService
{
    public function __construct(
        private readonly UserContextCache $cache,
        private readonly UnitOfWork $uow,
        private readonly Translator $translator,
        private readonly UsersRepository  $usersRepo,
        private readonly UserExceptionTranslator $exceptionTranslator,
        private readonly ProfileFormValidator $profileFormValidator,
        private readonly TokenResetService $tokenResetService,

        #[Inject(key: ServiceType::System)]
        private readonly CommonRuleProvider $systemRuleProvider,

        #[Inject(key: ServiceType::Post)]
        private readonly CommonRuleProvider $postRuleProvider,

        #[Inject(key: ServiceType::Publication)]
        private readonly CommonRuleProvider $pubRuleProvider
    ){}

    public function getList(UsersListQuery $query) : PaginatedList 
    {
        $criteria = CriteriasFactory::buildUserFromQuery($query, UserShortData::class);
        $items = $this->usersRepo->getList($criteria);

        return PaginatedList::fromArray($items, $query->pagination->page(), $query->pagination->pageSize());
    }

    public function loadContext(int $userId): ?UserContext
    {
        $user = null;

        try {
            $user = $this->cache->get($userId);
        } catch (Throwable $e) {
            error_log('[redis] user_ctx get failed: ' . $e->getMessage());
        }
        if ($user !== null) {
            return $user;
        }

        $user = $this->usersRepo->loadContext($userId);
        if ($user === null) {
            return null;
        }

        $sysRules = $this->systemRuleProvider->getRule($userId);
        $postRules = $this->postRuleProvider->getRule($userId);
        $pubRules = $this->pubRuleProvider->getRule($userId);

        $rulesCombination = RulesCombination::fromArray([
            'system' => $sysRules,
            'post' => $postRules,
            'publication' => $pubRules
        ]);

        $user = $user->withRules($rulesCombination);
        try {
            $this->cache->set($user, ttl: 300);
        } catch (Throwable $e) {
            error_log('[redis] user_ctx set failed: ' . $e->getMessage());
        }

        return $user;
    }

    public function forgetContext(int $userId): void
    {
        try {
            $this->cache->forget($userId);
        } catch (Throwable $e) {
            error_log('[redis] user_ctx forget failed: ' . $e->getMessage());
        }
    }

    public function retrieve(int $userId) : ?UserData
    {
        return $this->usersRepo->retrieve($userId);
    }

    public function block(int $userId) : void 
    {
        try{
            $blocked = $this->usersRepo->block($userId);
            if (!$blocked) throw new NotFoundException($this->translator->t('errors.common.not_found'), ErrorCodes::NOT_FOUND);

            $this->tokenResetService->resetFromUser($userId);
        }
        catch(\PDOException $e){
            throw $this->exceptionTranslator->translate($e);
        }
    }

    public function unblock(int $userId) : void 
    {
        try{
            $unblocked = $this->usersRepo->unblock($userId);
            if (!$unblocked) throw new NotFoundException($this->translator->t('errors.common.not_found'), ErrorCodes::NOT_FOUND);
        }
        catch(\PDOException $e){
            throw $this->exceptionTranslator->translate($e);
        }
    }

    /**
     * Инвалидирует все ранее выданные JWT пользователя через token blocker.
     * Текущая сессия администратора тоже завершится, если он выйдет из всех
     * сессий самому себе.
     */
    public function logoutAll(int $userId) : void
    {
        $this->tokenResetService->resetFromUser($userId);
    }

    public function editProfile(int $userId, ProfileForm $form)
    {
        $errorBag = $this->profileFormValidator->validateOne($form);
        if (!$errorBag->isEmpty()) throw new ValidationException($errorBag->all());

        try{
            $this->usersRepo->editProfile($userId, $form->name, $form->surname, $form->bio, $form->avatar);
        }
        catch(\PDOException $e){
            throw $this->exceptionTranslator->translate($e);
        }
    }
}