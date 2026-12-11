<?php
declare(strict_types=1);

namespace App\Controllers\Api\Files;

use App\Controllers\Controller;

use App\Http\HttpContext;
use App\Http\HttpException;
use App\Http\Response;
use App\Extensions\UploadedFiles;
use App\Extensions\EnumExtensions;
use App\Exceptions\NotFoundException;
use App\Exceptions\UnauthorizedException;
use App\Exceptions\ForbiddenException;

use App\Models\Files\File;
use App\Models\Errors\Error;
use App\Models\Errors\ValidationError;
use App\Models\Uuid;
use App\Models\Enums\FileCategory;

use App\Extensions\Parsers\RouteParamParser;

use App\Services\Storage\FileService;
use App\Storage\FileStorage;

use App\Lib\Settings\StorageSettings;
use App\Lib\I18n\Translator;
use App\Constants;
use App\ErrorCodes;

final class FileController extends Controller
{
    public function __construct(
        private readonly FileService $service,
        private readonly StorageSettings $settings,
        private readonly FileStorage $storage,
        private readonly Translator $translator
    ) {}

    public function upload(HttpContext $context): Response
    {
        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if (empty($userId))
            return $this->jsonError(new Error(ErrorCodes::UNAUTHORIZED, "Authorize first"), 401);

        $body = $context->request->body();
        $category = EnumExtensions::tryResolve(FileCategory::class, $body['category'] ?? null);
        if ($category === null)
            return $this->jsonError(new ValidationError(['category' => [$this->translator->t('errors.common.required')]]), 422);

        $upload = UploadedFiles::one($context->request->files, 'file');
        $file = $this->service->storePending($upload, $category, $userId);

        return $this->jsonCreatedId($file->id);
    }

    public function download(HttpContext $ctx, string $fileId): Response
    {
        $file = $this->resolveFile($ctx, $fileId);
        return $this->fileResponse($file, disposition: 'attachment');
    }

    public function preview(HttpContext $ctx, string $fileId): Response
    {
        $file = $this->resolveFile($ctx, $fileId);
        return $this->fileResponse($file, disposition: 'inline');
    }

    public function delete(HttpContext $context, string $fileId)
    {
        $uuid = RouteParamParser::uuid(['u' => $fileId], 'u');

        $userId = $context->attribute(Constants::USER_ID_ATTR);
        if ($userId === null) {
            throw new UnauthorizedException($this->translator->t("errors.common.unauthorized"));
        }

        $file = $this->service->retrieve($uuid);
        if ($file === null) {
            throw new NotFoundException($this->translator->t("errors.common.not_found"), ErrorCodes::NOT_FOUND);
        }

        if (!$this->service->isOwnedBy($uuid, (int)$userId)) {
            throw new ForbiddenException($this->translator->t("errors.common.forbidden"));
        }

        $this->service->delete($uuid);
        return $this->jsonEmpty(204);
    }

    // ---------- internals ----------

    private function resolveFile(HttpContext $ctx, string $fileId): File
    {
        $fileId = RouteParamParser::uuid(['u' => $fileId], 'u');
        $file = $this->service->retrieve($fileId);

        if ($file === null) {
            throw new NotFoundException($this->translator->t("errors.common.not_found"), ErrorCodes::NOT_FOUND);
        }

        $this->authorize($ctx, $file);
        return $file;
    }

    private function fileResponse(File $file, string $disposition): Response
    {
        $headers = [
            'Content-Type'        => $file->mimeType,
            'Content-Disposition' => $this->buildContentDisposition($disposition, $file->originalName),
            'Cache-Control'       => $this->buildCacheControl($file),
        ];

        if (!$this->settings->isS3() && $this->settings->useXAccel) {
            return new Response('', 200, $headers + [
                'X-Accel-Redirect' => $this->settings->internalUrlPrefix . '/' . $file->path,
            ]);
        }

        return $this->streamResponse($file, $headers);
    }

    private function authorize(HttpContext $ctx, File $file): void
    {
        if ($this->settings->fileIsPublic($file->category)) {
            return;
        }

        $userId = $ctx->attribute(Constants::USER_ID_ATTR);
        if ($userId === null) {
            throw new UnauthorizedException($this->translator->t("errors.common.unauthorized"));
        }

        $userId = (int)$userId;
        if (!$this->service->isOwnedBy($file->id, $userId)
            && !$this->service->isReadablePublicationFile($file->id, $userId)
        ) {
            throw new ForbiddenException($this->translator->t("errors.common.forbidden"));
        }
    }

    private function buildContentDisposition(string $disposition, string $filename): string
    {
        $ascii = preg_replace('/[^\x20-\x7E]/', '_', $filename);
        $ascii = str_replace(['"', '\\', "\r", "\n"], '', $ascii);

        if ($ascii === '') {
            $ascii = 'download';
        }

        $encoded = rawurlencode($filename);

        return "$disposition; filename=\"$ascii\"; filename*=UTF-8''$encoded";
    }

    private function buildCacheControl(File $file): string
    {
        if ($this->settings->fileIsPublic($file->category)) {
            return 'public, max-age=31536000, immutable';
        }

        return 'private, max-age=3600';
    }

    private function streamResponse(File $file, array $headers): Response
    {
        if (!$this->storage->exists($file->path)) {
            throw new HttpException('File missing in storage', 404);
        }

        return Response::stream(
            writer: function () use ($file): void {
                foreach ($this->storage->readChunks($file->path) as $chunk) {
                    if (connection_aborted()) {
                        return;
                    }

                    echo $chunk;
                    flush();
                }
            },
            status: 200,
            headers: $headers + [
                'Content-Length' => (string) $file->size,
            ],
        );
    }
}