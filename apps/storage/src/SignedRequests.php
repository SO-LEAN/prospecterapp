<?php

declare(strict_types=1);

namespace App;

use Aws\S3\PostObjectV4;
use Aws\S3\S3Client;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * A browser sends these requests to the bucket itself, so the files never pass through the storage (ADR 0077).
 */
final readonly class SignedRequests
{
    private const string NOT_IN_A_FALLBACK_NAME = '/[^\x20-\x7e]|[%"\\\\\/]/u';

    public function __construct(private S3Client $browserClient)
    {
    }

    /**
     * @return array{url: string, fields: array<string, string>}
     */
    public function uploadForm(string $bucket, string $key, int $heaviest, string $lasting): array
    {
        $form = new PostObjectV4($this->browserClient, $bucket, ['key' => $key], [
            ['bucket' => $bucket],
            ['eq', '$key', $key],
            ['starts-with', '$Content-Type', ''],
            ['content-length-range', 1, $heaviest],
        ], $lasting);

        return ['url' => Typed::string($form->getFormAttributes()['action']), 'fields' => Typed::namedStrings($form->getFormInputs())];
    }

    public function download(string $bucket, string $key, string $name, string $lasting): string
    {
        $command = $this->browserClient->getCommand('GetObject', [
            'Bucket' => $bucket,
            'Key' => $key,
            'ResponseContentDisposition' => $this->attachmentNamed($name),
        ]);

        return (string) $this->browserClient->createPresignedRequest($command, $lasting)->getUri();
    }

    /**
     * The ASCII fallback is for the browsers that read no UTF-8 name.
     */
    private function attachmentNamed(string $name): string
    {
        $name = strtr($name, ['/' => '_', '\\' => '_']);

        return HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $name, (string) preg_replace(self::NOT_IN_A_FALLBACK_NAME, '_', $name));
    }
}
