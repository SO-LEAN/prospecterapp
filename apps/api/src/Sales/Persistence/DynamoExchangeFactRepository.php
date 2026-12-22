<?php

declare(strict_types=1);

namespace App\Sales\Persistence;

use App\Shared\Persistence\Table;
use Prospecter\Core\Sales\Domain\Model\ExchangeFact;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Repository\ExchangeFactRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class DynamoExchangeFactRepository implements ExchangeFactRepository
{
    public function __construct(#[Target] private Table $salesTable)
    {
    }

    public function find(AccountId $accountId, ExchangeId $exchange): ?ExchangeFact
    {
        $item = $this->salesTable->item(SalesKeys::exchangesOf($accountId->value), SalesKeys::exchange($exchange->value));

        return null === $item ? null : ExchangeFactDocument::fact($accountId, $item);
    }

    public function save(ExchangeFact $fact): void
    {
        $this->salesTable->transact([$this->salesTable->revising(ExchangeFactDocument::item($fact))]);
    }
}
