<?php
declare(strict_types=1);

namespace App\Controllers\Api\Reports;

use App\Controllers\Controller;
use App\Extensions\Parsers\RouteParamParser;
use App\Forms\Reports\ReportForm;
use App\Http\HttpContext;
use App\Models\Errors\Error;
use App\Models\Queries\Reports\ReportsListQuery;
use App\Services\Reports\ReportsService;
use App\Constants;
use App\ErrorCodes;

final class ReportsController extends Controller
{
    public function __construct(
        private readonly ReportsService $reportsService
    ) {}

    public function create(HttpContext $context)
    {
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return $this->jsonError(new Error(ErrorCodes::UNAUTHORIZED, "Authorize first"), 401);

        $form = ReportForm::fromInput($context->request->body());
        $id = $this->reportsService->create($userId, $form);
        return $this->jsonCreatedId($id, 201);
    }

    public function list(HttpContext $context)
    {
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return $this->jsonError(new Error(ErrorCodes::UNAUTHORIZED, "Authorize first"), 401);

        $query = ReportsListQuery::fromInput($context->request->query);
        $list = $this->reportsService->getList($userId, $query);
        return $this->jsonList($list->getArray(), [
            'page' => $list->getPage(),
            'pageSize' => $list->getPageSize(),
            'hasNext' => $list->hasNext(),
        ]);
    }

    public function solve(HttpContext $context, string $id)
    {
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return $this->jsonError(new Error(ErrorCodes::UNAUTHORIZED, "Authorize first"), 401);

        $reportId = RouteParamParser::positiveInt(['id' => $id], 'id');
        $this->reportsService->solve($userId, $reportId);
        return $this->jsonEmpty();
    }

    public function discard(HttpContext $context, string $id)
    {
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return $this->jsonError(new Error(ErrorCodes::UNAUTHORIZED, "Authorize first"), 401);

        $reportId = RouteParamParser::positiveInt(['id' => $id], 'id');
        $this->reportsService->discard($userId, $reportId);
        return $this->jsonEmpty();
    }
}
