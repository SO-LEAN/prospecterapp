<?php

declare(strict_types=1);

namespace App\SignIn\Command;

use App\Accounts\Persistence\DynamoMemberProfiles;
use App\Shared\CommandBus;
use Prospecter\Core\PersonalData\Application\Profile\GiveTheProfileItsLoginEmail\GiveTheProfileItsLoginEmail;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Gives every member's profile without an email the email the member signs in with. The members registered before a
 * profile started with it have none (ADR 0032, amended). Run it once on an instance, after the deployment; run again,
 * it changes nothing.
 */
#[AsCommand(name: 'app:profiles:give-login-emails', description: 'Give every member\'s profile without an email the email the member signs in with')]
final readonly class GiveProfilesTheirLoginEmailsCommand
{
    public function __construct(
        private DynamoMemberProfiles $memberProfiles,
        private CommandBus $commandBus,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $members = $this->memberProfiles->all();

        foreach ($members as $member => $profile) {
            $this->commandBus->dispatch(new GiveTheProfileItsLoginEmail(memberId: $member, profileId: $profile, executedAt: $this->clock->now()));
        }

        $io->success(sprintf('Checked the profiles of %d member(s).', count($members)));

        return Command::SUCCESS;
    }
}
