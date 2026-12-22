<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity;

use Prospecter\Core\Sales\Domain\Model\ExchangeFact;
use Prospecter\Core\Sales\Domain\Repository\ExchangeFactRepository;

final readonly class ExchangeFactKeeper
{
    public function __construct(private ExchangeFactRepository $facts)
    {
    }

    public function keep(ExchangeFact $fact): void
    {
        if ($fact->replaces($this->facts->find($fact->accountId, $fact->id))) {
            $this->facts->save($fact);
        }
    }
}
