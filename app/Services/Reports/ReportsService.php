<?php
declare(strict_types=1);

namespace App\Services\Reports;

use App\Attributes\Inject;
use App\Exceptions\ConflictException;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Forms\Reports\ReportForm;
use App\Lib\I18n\Translator;
use App\Models\Access\Rules\PostAccessRules;
use App\Models\Access\Rules\SystemAccessRules;
use App\Models\Access\Rules\SystemPublicationAccessRules;
use App\Models\Enums\ReportStatus;
use App\Models\Enums\ReportTarget;
use App\Models\Enums\ServiceType;
use App\Models\PaginatedList;
use App\Models\Queries\Reports\ReportsListQuery;
use App\Models\Reports\Report;
use App\Models\Reports\ReportListItem;
use App\Repositories\Reports\ReportsRepository;
use App\Repositories\RuleProviders\Common\CommonRuleProvider;
use App\Services\Configuration\UnitOfWork;
use App\Services\Publications\PostsService;
use App\Services\Users\UsersService;
use App\Validators\Reports\ReportFormValidator;

final class ReportsService
{
    public function __construct(
        private readonly ReportsRepository $repository,
        private readonly ReportFormValidator $validator,
        private readonly Translator $translator,
        private readonly UnitOfWork $uow,
        private readonly UsersService $usersService,
        private readonly PostsService $postsService,

        #[Inject(key: ServiceType::System)]
        private readonly CommonRuleProvider $systemRules,

        #[Inject(key: ServiceType::Post)]
        private readonly CommonRuleProvider $postRules,

        #[Inject(key: ServiceType::Publication)]
        private readonly CommonRuleProvider $publicationRules,
    ) {}

    public function create(int $reporterId, ReportForm $form) : int
    {
        $bag = $this->validator->validateOne($form);
        if (!$bag->isEmpty()) throw new ValidationException($bag->all());

        $target = ReportTarget::from($form->targetType);
        $row = $this->repository->getTarget($target, $form->targetId);
        if ($row === null) {
            throw new NotFoundException($this->translator->t('errors.common.not_found'));
        }

        if (!(bool) ($row['is_active'] ?? false)) {
            throw new NotFoundException($this->translator->t('errors.common.not_found'));
        }

        $ownerId = (int) ($row['owner_id'] ?? 0);
        if ($ownerId > 0 && $ownerId === $reporterId) {
            throw new ForbiddenException($this->translator->t('errors.reports.self'));
        }

        if ($this->repository->hasOpenReport($reporterId, $target, $form->targetId)) {
            throw new ConflictException($this->translator->t('errors.reports.duplicate'));
        }

        try {
            return $this->repository->create(
                $reporterId,
                $target,
                $form->targetId,
                $form->reasonCode,
                $form->message,
            );
        } catch (\PDOException $e) {
            if ($e->getCode() === '23505') {
                throw new ConflictException($this->translator->t('errors.reports.duplicate'));
            }
            throw $e;
        }
    }

    /** @return PaginatedList<ReportListItem> */
    public function getList(int $adminId, ReportsListQuery $query) : PaginatedList
    {
        $this->assertCanView($adminId);

        $items = $this->repository->getList($query);
        return PaginatedList::fromArray(
            $items,
            $query->pagination->page(),
            $query->pagination->pageSize(),
        );
    }

    public function solve(int $adminId, int $reportId) : void
    {
        $this->assertCanView($adminId);

        $this->uow->transactional(function () use ($adminId, $reportId) {
            $initial = $this->repository->getById($reportId);
            if ($initial === null) {
                throw new NotFoundException($this->translator->t('errors.common.not_found'));
            }

            // Serialize solves for the same target: without this, two reports
            // on one post/publication can deadlock while both delete it.
            $this->repository->lockTarget($initial->targetType, $initial->targetId());

            $report = $this->requireOpenReport($reportId, true);
            $target = $this->requireTarget($report);
            $this->assertCanActOn($adminId, $report->targetType);

            $ownerId = (int) ($target['owner_id'] ?? 0);
            $active = (bool) ($target['is_active'] ?? false);

            if ($report->targetType === ReportTarget::User) {
                $this->solveUser($target, $ownerId, $active);
            } elseif ($report->targetType === ReportTarget::Post) {
                $this->solvePost($report->targetId(), $active);
            } else {
                $this->solvePublication($report->targetId(), $active);
            }

            $this->repository->resolveTarget($report->targetType, $report->targetId(), $adminId);
        });
    }

    public function discard(int $adminId, int $reportId) : void
    {
        $this->assertCanView($adminId);

        $report = $this->requireOpenReport($reportId);
        $this->assertCanActOn($adminId, $report->targetType);

        if (!$this->repository->discard($reportId, $adminId)) {
            throw new ConflictException($this->translator->t('errors.reports.already_resolved'));
        }
    }

    public function canViewReports(int $userId) : bool
    {
        return $this->canBlockUsers($userId)
            || $this->canDeletePosts($userId)
            || $this->canDeletePublications($userId);
    }

    public function canBlockUsers(int $userId) : bool
    {
        $rules = $this->systemRules->getRule($userId);
        return $rules instanceof SystemAccessRules && $rules->manageAccounts;
    }

    public function canDeletePosts(int $userId) : bool
    {
        $rules = $this->postRules->getRule($userId);
        return $rules instanceof PostAccessRules && $rules->delete;
    }

    public function canDeletePublications(int $userId) : bool
    {
        $rules = $this->publicationRules->getRule($userId);
        return $rules instanceof SystemPublicationAccessRules && $rules->delete;
    }

    private function solveUser(array $target, int $userId, bool $active) : void
    {
        if (!$active || $userId <= 0) {
            return;
        }

        if ((bool) ($target['is_blocked'] ?? false)) return;
        $this->usersService->block($userId);
    }

    private function solvePost(int $postId, bool $active) : void
    {
        if (!$active) return;
        $this->postsService->removeComment($postId);
    }

    private function solvePublication(int $publicationId, bool $active) : void
    {
        if (!$active) return;
        if (!$this->repository->deletePublication($publicationId)) {
            throw new NotFoundException($this->translator->t('errors.common.not_found'));
        }
    }

    private function requireOpenReport(int $reportId, bool $forUpdate = false) : Report
    {
        $report = $this->repository->getById($reportId, $forUpdate);
        if ($report === null) {
            throw new NotFoundException($this->translator->t('errors.common.not_found'));
        }
        if ($report->status !== ReportStatus::Open) {
            throw new ConflictException($this->translator->t('errors.reports.already_resolved'));
        }
        return $report;
    }

    /** @return array{id:int, owner_id:int, title:string, is_active:bool, is_blocked?:bool} */
    private function requireTarget(Report $report) : array
    {
        $target = $this->repository->getTarget($report->targetType, $report->targetId());
        if ($target === null) {
            throw new NotFoundException($this->translator->t('errors.common.not_found'));
        }
        return $target;
    }

    private function assertCanView(int $userId) : void
    {
        if (!$this->canViewReports($userId)) {
            throw new ForbiddenException($this->translator->t('errors.policies.access.system'));
        }
    }

    private function assertCanActOn(int $userId, ReportTarget $target) : void
    {
        $allowed = match ($target) {
            ReportTarget::User => $this->canBlockUsers($userId),
            ReportTarget::Post => $this->canDeletePosts($userId),
            ReportTarget::Publication => $this->canDeletePublications($userId),
        };

        if (!$allowed) {
            throw new ForbiddenException($this->translator->t('errors.policies.access.system'));
        }
    }
}
