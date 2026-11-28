<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\RegisterTheFounder;

use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Repository\MemberRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Registers an account's founder once Accounts opened it.
 */
final readonly class RegisterTheFounderHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private MemberRepository $members,
        private Events $events,
    ) {
    }

    public function __invoke(RegisterTheFounder $command): void
    {
        $founder = Member::registerTheFounder(new MemberId($command->founderId), new AccountId($command->accountId), new ProfileId($command->founderProfileId), $command->executedAt);
        $this->members->save($founder);
        $this->publishWhatHappenedTo($founder);
    }
}
