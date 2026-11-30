<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Profile\CollectTheMemberProfile;

use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\PersonalData\Domain\Repository\PersonRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Collects an empty profile for a member registered in an account. The member fills it in (ADR 0031, 0075). A
 * profile already collected stays as it is (ADR 0239).
 */
final readonly class CollectTheMemberProfileHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private PersonRepository $persons,
        private Events $events,
    ) {
    }

    public function __invoke(CollectTheMemberProfile $command): void
    {
        $id = new PersonId($command->profileId);

        if ($this->isCollected($id)) {
            return;
        }

        $profile = Person::collect(new Gesture(new AccountId($command->accountId), new MemberId($command->registeredBy), $command->executedAt), $id, Purpose::Membership);
        $this->persons->save($profile);
        $this->publishWhatHappenedTo($profile);
    }

    private function isCollected(PersonId $id): bool
    {
        return [] !== $this->persons->ofIds([$id]);
    }
}
