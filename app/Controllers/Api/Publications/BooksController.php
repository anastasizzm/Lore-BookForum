<?php
declare(strict_types=1);

namespace App\Controllers\Api\Publications;

use App\Services\Permissions\PublicationPermissionsService;
use App\Services\Publications\BooksService;

use App\Models\Queries\Publications\BooksListQuery;
use App\Models\Queries\PropertiesQuery;
use App\Forms\Publications\BookForm;
use App\Forms\Publications\BookContentForm;
use App\Forms\Publications\RateForm;
use App\Forms\Publications\BookPatchForm;
use App\Models\Enums\BookFormat;
use App\Extensions\Parsers\RouteParamParser;
use App\Extensions\Parsers\QueryParser;
use App\Models\Enums\ServiceType;
use App\Repositories\RuleProviders\Common\CommonRuleProvider;
use App\Attributes\Inject;

use App\Controllers\Controller;

use App\Http\HttpContext;
use App\Exceptions\ValidationException;
use App\Models\Errors\Error;

use App\ErrorCodes;
use App\Constants;

final class BooksController extends PublicationsController
{
    public function __construct(
        #[Inject(key: ServiceType::Publication)]
        CommonRuleProvider $ruleProvider,
        BooksService $booksService,
        PublicationPermissionsService $permsService
    ){
        parent::__construct($ruleProvider, $booksService, $permsService);
    }

    public function list(HttpContext $context)
    {
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return $this->jsonError(new Error(ErrorCodes::UNAUTHORIZED, "Authorize first"), 401);

        $query = BooksListQuery::fromInput($context->request->query, $userId);
        $paginatedList = $this->service->getListWithContext($query);
        return $this->jsonList($paginatedList->getArray(), [
                'page' => $paginatedList->getPage(),
                'pageSize' => $paginatedList->getPageSize(),
                'hasNext' => $paginatedList->hasNext(),
            ]);
    }

    public function retrieve(HttpContext $context, string $id)
    {
        $bookId = RouteParamParser::positiveInt(['id' => $id], 'id');

        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return $this->jsonError(new Error(ErrorCodes::UNAUTHORIZED, "Authorize first"), 401);

        $props = PropertiesQuery::fromInput($context->request->query);
        $item = $this->service->retrieveWithContext($bookId, $props, $userId);
        if ($item === NULL)
            return $this->jsonError(new Error(ErrorCodes::NOT_FOUND, "Not found"), 404);

        return $this->jsonObject($item);
    }

    public function listContents(HttpContext $context, string $id)
    {
        $bookId = RouteParamParser::positiveInt(['id' => $id], 'id');
        $items = $this->service->getContents($bookId);
        return $this->jsonList($items);
    }
    
    public function create(HttpContext $context)
    {
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return $this->jsonError(new Error(ErrorCodes::UNAUTHORIZED, "Authorize first"), 401);

        $formData = $context->request->body();
        $bookId = $this->service->create(
            BookForm::fromInput($formData),
            $userId
        );
        return $this->jsonCreatedId($bookId);
    }

    public function update(HttpContext $context, string $id) 
    {
        $bookId = RouteParamParser::positiveInt(['id' => $id], 'id');

        $formData = $context->request->body();
        $this->service->update($bookId, BookPatchForm::fromInput($formData));
        return $this->jsonEmpty();
    }

    public function addContent(HttpContext $context, string $id)
    {
        $bookId = RouteParamParser::positiveInt(['id' => $id], 'id');
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return $this->jsonError(new Error(ErrorCodes::UNAUTHORIZED, "Authorize first"), 401);

        $formData = $context->request->body();
        $this->service->addContent($bookId, BookContentForm::fromInput($formData), $userId);
        return $this->jsonEmpty();
    }

    public function removeContent(HttpContext $context, string $id, string $contentId)
    {
        $bookId = RouteParamParser::positiveInt(['id' => $id], 'id');
        $contentId = RouteParamParser::uuid(['id' => $contentId], 'id');
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return $this->jsonError(new Error(ErrorCodes::UNAUTHORIZED, "Authorize first"), 401);

        $this->service->removeContent($bookId, $contentId, $userId);
        return $this->jsonEmpty(204);
    }
}