<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\RegisterTheAttachedMember;

use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\Newcomer;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Repository\MemberRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class RegisterTheAttachedMemberHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private MemberRepository $members, private Events $events)
    {
    }

    public function __invoke(RegisterTheAttachedMember $command): void
    {
        $member = Member::registerFromSignUp(
            new AccountId($command->accountId),
            new Newcomer(new MemberId($command->memberId), new ProfileId($command->profileId), array_map(Role::from(...), $command->roles)),
            $command->executedAt,
        );
        $this->members->save($member);
        $this->publishWhatHappenedTo($member);
    }
}
