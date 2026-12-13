<?php
declare(strict_types=1);

namespace App\Controllers\Additional;

use App\Controllers\Controller;

use App\Services\Users\UsersService;

use App\Http\HttpContext;
use App\Http\Response;
use App\Http\UrlGenerator;
use App\Models\Queries\Additional\BasicModelListQuery;
use App\Models\Queries\Additional\UserRoleListQuery;
use App\Models\Queries\Permissions\RolesUserListQuery;

use App\Models\Queries\PaginationQuery;
use App\Models\Queries\SortQuery;
use App\Extensions\Parsers\QueryParser;
use App\Models\Queries\PropertiesQuery;

use App\Services\Additional\CategoriesService;
use App\Services\Additional\GenresService;
use App\Services\Additional\TypesService;
use App\Services\Additional\RolesService;
use App\Services\Permissions\SystemPermissionsService;
use App\Services\Auth\AuthorizationService;
use App\Services\Reports\ReportsService;

use App\Models\Access\Operations\Posts\ControlPostOperation;
use App\Models\Access\Operations\Publications\ControlPublicationOperation;
use App\Models\Access\Operations\System\ManageAdditionalsSystemOperation;
use App\Models\Access\Operations\System\ManagePeopleSystemOperation;
use App\Models\Access\Operations\System\ManageRolesSystemOperation;
use App\Models\Enums\ReportTarget;

use App\Constants;

final class AdminPanelController extends Controller
{
    public function __construct(
        private readonly UsersService $usersService,
        private readonly CategoriesService $categoriesService,
        private readonly GenresService $genresService,
        private readonly TypesService $typesService,
        private readonly RolesService $rolesService,
        private readonly SystemPermissionsService $permissionsService,
        private readonly ReportsService $reportsService,
        private readonly UrlGenerator $url
    ){}

    public function dashboard(HttpContext $context)
    {
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return Response::redirect($this->url->url('login', query: ['redirect' => $context->request->pathWithQuery()]));

        $userContext = $this->usersService->loadContext($userId);
        return $this->render('admin/dashboard', [
            'user' => $userContext,
            'allowed' => [
                'admin.reports.users' => $this->reportsService->canBlockUsers($userId),
                'admin.reports.posts' => $this->reportsService->canDeletePosts($userId),
                'admin.reports.publications' => $this->reportsService->canDeletePublications($userId),
            ],
        ]);
    }

    public function reports(HttpContext $context)
    {
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return Response::redirect($this->url->url('login', query: ['redirect' => $context->request->pathWithQuery()]));

        if ($this->reportsService->canBlockUsers($userId)) {
            return Response::redirect($this->url->url('admin.reports.users'));
        }
        if ($this->reportsService->canDeletePosts($userId)) {
            return Response::redirect($this->url->url('admin.reports.posts'));
        }
        if ($this->reportsService->canDeletePublications($userId)) {
            return Response::redirect($this->url->url('admin.reports.publications'));
        }

        return $this->renderForbid($this->url->url('admin'));
    }

    public function reportsUsers(HttpContext $context)
    {
        return $this->renderReportPage($context, ReportTarget::User);
    }

    public function reportsPosts(HttpContext $context)
    {
        return $this->renderReportPage($context, ReportTarget::Post);
    }

    public function reportsPublications(HttpContext $context)
    {
        return $this->renderReportPage($context, ReportTarget::Publication);
    }

    private function renderReportPage(HttpContext $context, ReportTarget $type)
    {
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return Response::redirect($this->url->url('login', query: ['redirect' => $context->request->pathWithQuery()]));

        $can = match ($type) {
            ReportTarget::User => $this->reportsService->canBlockUsers($userId),
            ReportTarget::Post => $this->reportsService->canDeletePosts($userId),
            ReportTarget::Publication => $this->reportsService->canDeletePublications($userId),
        };

        if (!$can) {
            return $this->renderForbid($this->url->url('admin'));
        }

        $userContext = $this->usersService->loadContext($userId);
        return $this->render('admin/reports', [
            'user' => $userContext,
            'reportType' => $type->value,
        ]);
    }

    public function categories(HttpContext $context)
    {
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return Response::redirect($this->url->url('login', query: ['redirect' => $context->request->pathWithQuery()]));

        $userContext = $this->usersService->loadContext($userId);
        try{
            $query = BasicModelListQuery::fromInput($context->request->query);
            $paginatedList = $this->categoriesService->getList($query);
            return $this->render('admin/categories', [
                'items' => $paginatedList->getArray(), 
                'meta' => [
                    'page' => $paginatedList->getPage(),
                    'pageSize' => $paginatedList->getPageSize(),
                    'hasNext' => $paginatedList->hasNext(),
                ], 
                'user' => $userContext,
            ]);
        }
        catch(ValidationException $e){
            return $this->render('admin/categories', [
                'innerMessages' => $e->toMessages(), 
                'user' => $userContext,
            ]);
        }    
    }

    public function genres(HttpContext $context)
    {
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return Response::redirect($this->url->url('login', query: ['redirect' => $context->request->pathWithQuery()]));

        $userContext = $this->usersService->loadContext($userId);
        try{
            $query = BasicModelListQuery::fromInput($context->request->query);
            $paginatedList = $this->genresService->getList($query);
            return $this->render('admin/genres', [
                'items' => $paginatedList->getArray(), 
                'meta' => [
                    'page' => $paginatedList->getPage(),
                    'pageSize' => $paginatedList->getPageSize(),
                    'hasNext' => $paginatedList->hasNext(),
                ], 
                'user' => $userContext,
            ]);
        }
        catch(ValidationException $e){
            return $this->render('admin/genres', [
                'innerMessages' => $e->toMessages(), 
                'user' => $userContext,
            ]);
        }    
    }

    public function roles(HttpContext $context)
    {
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return Response::redirect($this->url->url('login', query: ['redirect' => $context->request->pathWithQuery()]));

        $userContext = $this->usersService->loadContext($userId);
        try{
            $query = UserRoleListQuery::fromInput($context->request->query);
            $paginatedList = $this->rolesService->getList($query);
            return $this->render('admin/all-roles', [
                'items' => $paginatedList->getArray(), 
                'meta' => [
                    'page' => $paginatedList->getPage(),
                    'pageSize' => $paginatedList->getPageSize(),
                    'hasNext' => $paginatedList->hasNext(),
                ], 
                'user' => $userContext,
            ]);
        }
        catch(ValidationException $e){
            return $this->render('admin/all-roles', [
                'innerMessages' => $e->toMessages(), 
                'user' => $userContext,
            ]);
        }    
    }

    public function types(HttpContext $context)
    {
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return Response::redirect($this->url->url('login', query: ['redirect' => $context->request->pathWithQuery()]));

        $userContext = $this->usersService->loadContext($userId);
        try{
            $query = BasicModelListQuery::fromInput($context->request->query);
            $paginatedList = $this->typesService->getList($query);
            return $this->render('admin/types', [
                'items' => $paginatedList->getArray(), 
                'meta' => [
                    'page' => $paginatedList->getPage(),
                    'pageSize' => $paginatedList->getPageSize(),
                    'hasNext' => $paginatedList->hasNext(),
                ], 
                'user' => $userContext,
            ]);
        }
        catch(ValidationException $e){
            return $this->render('admin/types', [
                'innerMessages' => $e->toMessages(), 
                'user' => $userContext,
            ]);
        }    
    }

    public function getSystemRoles(HttpContext $context)
    {
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return Response::redirect($this->url->url('login', query: ['redirect' => $context->request->pathWithQuery()]));

        $userContext = $this->usersService->loadContext($userId);
        $items = $this->permissionsService->getRolesWithContext($userId);
        return $this->render('admin/roles', [
                'items' => $items,
                'user' => $userContext,
            ]);
    }

    public function getUsers(HttpContext $context)
    {
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return Response::redirect($this->url->url('login', query: ['redirect' => $context->request->pathWithQuery()]));

        $userContext = $this->usersService->loadContext($userId);
        $q = $context->request->query;
        $query = new RolesUserListQuery(
            pagination: PaginationQuery::fromInput($q),
            sort: SortQuery::fromInput($q),
            properties: PropertiesQuery::fromRaw("roles"),
            roleId: QueryParser::optionalPositiveInt($q, 'role')
        );
        $paginatedList = $this->permissionsService->getUsersWithContext($query, $userId);
        return $this->render('admin/users', [
                'items' => $paginatedList->getArray(), 
                'meta' => [
                    'page' => $paginatedList->getPage(),
                    'pageSize' => $paginatedList->getPageSize(),
                    'hasNext' => $paginatedList->hasNext(),
                ], 
                'user' => $userContext,
            ]);
    }
}