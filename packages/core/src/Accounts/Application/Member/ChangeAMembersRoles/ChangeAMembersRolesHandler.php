<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\ChangeAMembersRoles;

use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Repository\MemberRepository;
use Prospecter\Core\Accounts\Domain\Service\AccountAdministrators;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ChangeAMembersRolesHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private MemberRepository $members, private AccountAdministrators $administrators, private Events $events)
    {
    }

    public function __invoke(ChangeAMembersRoles $command): void
    {
        $administrator = $this->members->get(new MemberId($command->administratorId));
        $member = $this->members->get(new MemberId($command->memberId));
        $member->changeRolesBy($administrator, array_map(Role::from(...), $command->roles), $command->executedAt);
        $this->administrators->ensureTheAccountKeepsOne($member);
        $this->members->save($member);
        $this->publishWhatHappenedTo($member);
    }
}
