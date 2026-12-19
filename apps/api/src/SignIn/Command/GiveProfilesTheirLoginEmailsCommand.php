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
#[AsCommand(name: 'app:profiles:give-login-emails', description: 'Give every member\'s profile the email the member signs in with, in place of any other one')]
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
        $failures = 0;

        foreach ($members as $member => $profile) {
            $failures += $this->give($member, $profile, $io) ? 0 : 1;
        }

        if (0 < $failures) {
            $io->warning(sprintf('Checked the profiles of %d member(s), of which %d failed.', count($members), $failures));

            return Command::FAILURE;
        }

        $io->success(sprintf('Checked the profiles of %d member(s).', count($members)));

        return Command::SUCCESS;
    }

    /**
     * A member whose profile cannot receive the email is reported, so that the members after them still receive theirs.
     */
    private function give(string $member, string $profile, SymfonyStyle $io): bool
    {
        try {
            $this->commandBus->dispatch(new GiveTheProfileItsLoginEmail(memberId: $member, profileId: $profile, executedAt: $this->clock->now()));
        } catch (\Throwable $failure) {
            $io->error(sprintf('The profile of member %s did not receive their login email: %s', $member, $failure->getMessage()));

            return false;
        }

        return true;
    }
}
