<?php

declare(strict_types=1);

namespace App\Shared;

/**
 * On AWS, the services' token is not enough: the storage's internal entry asks for a signed request (ADR 0068).
 */
interface StorageAuthentication
{
    /**
     * @param array<string, string> $headers
     *
     * @return array<string, string> the headers to send
     */
    public function headersFor(string $method, string $url, array $headers, string $body): array;
}
