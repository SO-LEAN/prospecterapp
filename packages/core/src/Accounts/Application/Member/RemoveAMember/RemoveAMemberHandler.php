<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\RemoveAMember;

use Prospecter\Core\Accounts\Domain\Repository\MemberRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class RemoveAMemberHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private MemberRepository $members, private Events $events)
    {
    }

    public function __invoke(RemoveAMember $command): void
    {
        $administrator = $this->members->get(new MemberId($command->administratorId));
        $member = $this->members->get(new MemberId($command->memberId));
        $member->removeBy($administrator, $command->executedAt);
        $this->members->save($member);
        $this->publishWhatHappenedTo($member);
    }
}
