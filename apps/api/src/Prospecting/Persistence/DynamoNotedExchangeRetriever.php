<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Port\NotedExchangeRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFingerprint;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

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
