<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Repository;

use Prospecter\Core\Sales\Domain\Model\ExchangeFact;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface ExchangeFactRepository
{
    public function find(AccountId $accountId, ExchangeId $exchange): ?ExchangeFact;

    public function save(ExchangeFact $fact): void;
}
