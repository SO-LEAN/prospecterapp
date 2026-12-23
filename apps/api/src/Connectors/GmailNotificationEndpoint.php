<?php

declare(strict_types=1);

namespace App\Connectors;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Google issues the push tokens with this endpoint as their audience (ADR 0154).
 */
final readonly class GmailNotificationEndpoint
{
    public function __construct(
        #[Autowire(env: 'DEFAULT_URI')]
        private string $apiUrl,
    ) {
    }

    public function of(string $account): string
    {
        return sprintf('%s/api/accounts/%s/gmail-notifications', rtrim($this->apiUrl, '/'), $account);
    }
}
