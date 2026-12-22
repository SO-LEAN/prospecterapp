<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Port\NotedExchangeRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFingerprint;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the fingerprints that the in-memory repository registered, as the adapter reads their registrations.
 */
final readonly class InMemoryNotedExchangeRetriever implements NotedExchangeRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function fingerprintedAs(AccountId $accountId, ExchangeFingerprint $fingerprint): ?string
    {
        return $this->database->fingerprinted($accountId, $fingerprint)?->exchange->value;
    }
}
