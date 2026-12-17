<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Profile\GiveTheProfileItsLoginEmail;

use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Repository\PersonRepository;
use Prospecter\Core\PersonalData\Domain\Service\AvailableLoginEmail;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Gives a member's profile without an email the email the member signs in with: the profiles collected before they
 * started with it. A member without credentials yet, or whose login email another member profile of the account holds,
 * leaves the profile as it is.
 */
final readonly class GiveTheProfileItsLoginEmailHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private PersonRepository $persons,
        private AvailableLoginEmail $loginEmail,
        private Events $events,
    ) {
    }

    public function __invoke(GiveTheProfileItsLoginEmail $command): void
    {
        $member = new MemberId($command->memberId);
        $profile = $this->persons->get(new PersonId($command->profileId));
        $loginEmail = $this->loginEmail->of($member, $profile->accountId(), $profile->id());

        if (null === $loginEmail) {
            return;
        }

        $profile->receiveTheLoginEmail($loginEmail, $member, $command->executedAt);
        $this->persons->save($profile);
        $this->publishWhatHappenedTo($profile);
    }
}
