<?php

declare(strict_types=1);

namespace App\Campaigns\Command;

use App\Campaigns\AntiCorruption\AccountsTaggedAccounts;
use App\Shared\Persistence\ConditionFailed;
use Prospecter\Core\Campaigns\Application\Tagging\RebuildTags\RebuildTags;
use Prospecter\Core\Campaigns\Application\Tagging\RebuildTags\RebuildTagsHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Each fact commits its own unit of work, so the command calls the handler outside the command bus (ADR 0141).
 */
#[AsCommand(name: 'app:tags:rebuild', description: 'Record again the facts that the contacts\' tags are derived from, for every account or for one')]
final readonly class RebuildTagsCommand
{
    private const int RETRIES_OF_A_CONFLICT = 3;

    public function __construct(private RebuildTagsHandler $rebuildTags, private AccountsTaggedAccounts $taggedAccounts)
    {
    }

    public function __invoke(SymfonyStyle $io, #[Option(description: 'The account to rebuild. Without it, every account is rebuilt')] ?string $account = null): int
    {
        $this->rebuildStartingAgainOnAConflict($io, $account);
        $io->success(sprintf('The tags are rebuilt for %d account(s).', null === $account ? iterator_count($this->taggedAccounts->all()) : 1));

        return Command::SUCCESS;
    }

    private function rebuildStartingAgainOnAConflict(SymfonyStyle $io, ?string $account): void
    {
        for ($retry = 1;; ++$retry) {
            try {
                ($this->rebuildTags)(new RebuildTags($account));

                return;
            } catch (ConditionFailed $conflict) {
                if ($retry > self::RETRIES_OF_A_CONFLICT) {
                    throw $conflict;
                }

                $io->warning('A fact recorded meanwhile cancelled the rebuild: starting it again.');
            }
        }
    }
}
