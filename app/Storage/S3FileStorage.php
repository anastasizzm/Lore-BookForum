<?php
declare(strict_types=1);

namespace App\Storage;

use Aws\S3\Exception\S3Exception;
use Aws\S3\S3Client;
use RuntimeException;

use App\Lib\Settings\S3Settings;
use App\Models\Files\StoredFile;

final class S3FileStorage implements FileStorage
{
    private readonly S3Client $client;

    public function __construct(
        private readonly S3Settings $settings
    ) {
        $settings->assertConfigured();

        $this->client = new S3Client([
            'version' => 'latest',
            'region' => $settings->region,
            'endpoint' => $settings->endpoint,
            'use_path_style_endpoint' => $settings->usePathStyle,
            'credentials' => [
                'key' => $settings->accessKey,
                'secret' => $settings->secretKey,
            ],
        ]);
    }

    public function store(
        string $localPath,
        string $uuid,
        string $extension,
        string $mimeType,
    ): StoredFile {
        $path = $this->buildPath($uuid, $extension);
        $size = filesize($localPath);

        if ($size === false) {
            throw new RuntimeException("Cannot stat file: $localPath");
        }

        $this->client->putObject([
            'Bucket' => $this->settings->bucket,
            'Key' => $path,
            'SourceFile' => $localPath,
            'ContentType' => $mimeType,
        ]);

        return new StoredFile(
            path: $path,
            mimeType: $mimeType,
            size: $size,
        );
    }

    public function delete(string $path): void
    {
        $this->client->deleteObject([
            'Bucket' => $this->settings->bucket,
            'Key' => $path,
        ]);
    }

    public function exists(string $path): bool
    {
        try {
            $this->client->headObject([
                'Bucket' => $this->settings->bucket,
                'Key' => $path,
            ]);

            return true;
        } catch (S3Exception $e) {
            if ($e->getStatusCode() === 404 || $e->getAwsErrorCode() === 'NoSuchKey') {
                return false;
            }

            throw $e;
        }
    }

    public function readChunks(string $path, int $offset = 0, ?int $length = null): iterable
    {
        $args = [
            'Bucket' => $this->settings->bucket,
            'Key' => $path,
        ];

        if ($offset > 0 || $length !== null) {
            $rangeEnd = $length === null ? '' : (string) ($offset + $length - 1);
            $args['Range'] = 'bytes=' . $offset . '-' . $rangeEnd;
        }

        $result = $this->client->getObject($args);
        $body = $result['Body'];

        try {
            while (!$body->eof()) {
                $chunk = $body->read(8192);

                if ($chunk === '') {
                    break;
                }

                yield $chunk;
            }
        } finally {
            $body->close();
        }
    }

    private function buildPath(string $uuid, string $extension): string
    {
        $path = ObjectKey::build($uuid, $extension);

        if ($this->settings->prefix !== '') {
            $path = $this->settings->prefix . '/' . $path;
        }

        return $path;
    }
}
