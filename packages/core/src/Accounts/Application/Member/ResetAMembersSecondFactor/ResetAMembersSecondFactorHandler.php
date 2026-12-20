<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\ResetAMembersSecondFactor;

use Prospecter\Core\Accounts\Domain\Port\SecondFactors;
use Prospecter\Core\Accounts\Domain\Repository\MemberRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ResetAMembersSecondFactorHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private MemberRepository $members, private SecondFactors $secondFactors, private Events $events)
    {
    }

    public function __invoke(ResetAMembersSecondFactor $command): void
    {
        $administrator = $this->members->get(new MemberId($command->administratorId));
        $member = $this->members->get(new MemberId($command->memberId));
        $member->resetSecondFactorBy($administrator, $command->executedAt);
        $this->secondFactors->reset($member->id());
        $this->publishWhatHappenedTo($member);
    }
}
