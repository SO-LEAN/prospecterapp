<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Sales\Domain\Model\ExchangeFact;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Repository\ExchangeFactRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class InMemoryExchangeFactRepository implements ExchangeFactRepository
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function find(AccountId $accountId, ExchangeId $exchange): ?ExchangeFact
    {
        return $this->database->salesExchangeFact($accountId->value, $exchange->value);
    }

    public function save(ExchangeFact $fact): void
    {
        $this->database->storeSalesExchangeFact($fact);
    }
}
