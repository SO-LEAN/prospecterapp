<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\KeepExchangeFact;

use Prospecter\Core\Sales\Domain\Model\ExchangeFact;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Repository\ExchangeFactRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class KeepExchangeFactHandler implements CommandHandler
{
    public function __construct(private ExchangeFactRepository $facts)
    {
    }

    public function __invoke(KeepExchangeFact $command): void
    {
        $fact = new ExchangeFact(new AccountId($command->accountId), new ExchangeId($command->exchangeId), $command->revision, $command->present, $command->status, $command->notedAt);

        if ($fact->replaces($this->facts->find($fact->accountId, $fact->id))) {
            $this->facts->save($fact);
        }
    }
}
