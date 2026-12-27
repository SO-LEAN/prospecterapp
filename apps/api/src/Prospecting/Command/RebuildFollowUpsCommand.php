<?php

declare(strict_types=1);

namespace App\Prospecting\Command;

use Prospecter\Core\Prospecting\Application\Organization\RebuildFollowUps\RebuildFollowUps;
use Prospecter\Core\Prospecting\Application\Organization\RebuildFollowUps\RebuildFollowUpsHandler;
use Prospecter\Core\Prospecting\Application\Port\ProspectedOrganizationsRetriever;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Each follow-up commits its own unit of work, so the command calls its handler without a command's unit of work
 * (ADR 0103).
 */
#[AsCommand(name: 'app:follow-ups:rebuild', description: 'Recompute the follow-up of every organization from its exchanges and its to-dos, and of every contact from the exchanges with them')]
final readonly class RebuildFollowUpsCommand
{
    public function __construct(
        private ProspectedOrganizationsRetriever $organizations,
        private RebuildFollowUpsHandler $rebuildFollowUps,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        ($this->rebuildFollowUps)(new RebuildFollowUps($this->clock->now()));
        $io->success(sprintf('The follow-ups of %d organization(s) are rebuilt.', iterator_count($this->organizations->all())));

        return Command::SUCCESS;
    }
}
