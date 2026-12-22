<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Port\NotedExchangeRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFingerprint;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the registration of a fingerprint in its account, which `DynamoExchangeRepository` writes with the exchange
 * and keeps once the exchange is erased. It does not restore the exchange (ADR 0088, 0166).
 */
final readonly class DynamoNotedExchangeRetriever implements NotedExchangeRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function fingerprintedAs(AccountId $accountId, ExchangeFingerprint $fingerprint): ?string
    {
        $registration = $this->prospectingTable->item(ExchangeKeys::fingerprint($accountId->value, $fingerprint->value), ExchangeKeys::FINGERPRINT);

        return null === $registration ? null : Typed::string($registration['exchangeId']);
    }
}
