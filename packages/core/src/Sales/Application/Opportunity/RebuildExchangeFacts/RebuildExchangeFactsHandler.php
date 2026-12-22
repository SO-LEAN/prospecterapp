<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\RebuildExchangeFacts;

use Prospecter\Core\Sales\Application\Opportunity\ExchangeFactKeeper;
use Prospecter\Core\Sales\Domain\Port\PublishedExchangeFacts;
use Prospecter\Core\Sales\Domain\Port\SalesAccounts;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Port\UnitOfWork;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Each fact is its own unit of work, without a command's unit of work, as in the other contexts' rebuilds (ADR 0141).
 */
final readonly class RebuildExchangeFactsHandler implements CommandHandler
{
    public function __construct(
        private SalesAccounts $accounts,
        private PublishedExchangeFacts $published,
        private ExchangeFactKeeper $keeper,
        private UnitOfWork $unitOfWork,
    ) {
    }

    public function __invoke(RebuildExchangeFacts $command): void
    {
        foreach ($this->accountsOf($command) as $accountId) {
            foreach ($this->published->of($accountId) as $fact) {
                $this->unitOfWork->begin();

                try {
                    $this->keeper->keep($fact);
                    $this->unitOfWork->commit();
                } finally {
                    $this->unitOfWork->discard();
                }
            }
        }
    }

    /**
     * @return iterable<AccountId>
     */
    private function accountsOf(RebuildExchangeFacts $command): iterable
    {
        return null === $command->accountId ? $this->accounts->all() : [new AccountId($command->accountId)];
    }
}
