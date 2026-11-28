<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Profile\CollectTheFounderProfile;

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
 * Collects an empty profile for a new account's founder. The founder fills it in (ADR 0031, 0064).
 */
final readonly class CollectTheFounderProfileHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private PersonRepository $persons,
        private Events $events,
    ) {
    }

    public function __invoke(CollectTheFounderProfile $command): void
    {
        $profile = Person::collect(new Gesture(new AccountId($command->accountId), new MemberId($command->founderId), $command->executedAt), new PersonId($command->profileId), Purpose::Membership);
        $this->persons->save($profile);
        $this->publishWhatHappenedTo($profile);
    }
}
