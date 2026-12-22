<?php

declare(strict_types=1);

namespace App\Sales\Command;

use App\Sales\AntiCorruption\AccountsSalesAccounts;
use App\Shared\Persistence\ConditionFailed;
use Prospecter\Core\Sales\Application\Opportunity\RebuildExchangeFacts\RebuildExchangeFacts;
use Prospecter\Core\Sales\Application\Opportunity\RebuildExchangeFacts\RebuildExchangeFactsHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * When the worker keeps the same fact meanwhile and cancels the write, the rebuild starts again, three times at most.
 * The facts replace each other by revision, so nothing waits (ADR 0141).
 */
#[AsCommand(name: 'app:sales:exchange-facts:rebuild', description: 'Keep again in Sales the facts of the exchanges, as Prospecting gives them, for every account or for one')]
final readonly class RebuildExchangeFactsCommand
{
    private const int RETRIES_OF_A_CONFLICT = 3;

    public function __construct(private RebuildExchangeFactsHandler $rebuildExchangeFacts, private AccountsSalesAccounts $accounts)
    {
    }

    public function __invoke(SymfonyStyle $io, #[Option(description: 'The account to rebuild. Without it, every account is rebuilt')] ?string $account = null): int
    {
        $this->rebuildStartingAgainOnAConflict($io, $account);
        $io->success(sprintf('The exchanges\' facts are kept again in Sales for %d account(s).', null === $account ? iterator_count($this->accounts->all()) : 1));

        return Command::SUCCESS;
    }

    private function rebuildStartingAgainOnAConflict(SymfonyStyle $io, ?string $account): void
    {
        for ($retry = 1;; ++$retry) {
            try {
                ($this->rebuildExchangeFacts)(new RebuildExchangeFacts($account));

                return;
            } catch (ConditionFailed $conflict) {
                if ($retry > self::RETRIES_OF_A_CONFLICT) {
                    throw $conflict;
                }

                $io->warning('A fact kept meanwhile cancelled the rebuild: starting it again.');
            }
        }
    }
}
