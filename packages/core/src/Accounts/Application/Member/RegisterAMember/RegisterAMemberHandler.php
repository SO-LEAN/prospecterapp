<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\RegisterAMember;

use Prospecter\Core\Accounts\Domain\Exception\LoginEmailTaken;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\Newcomer;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Port\LoginEmailHolders;
use Prospecter\Core\Accounts\Domain\Repository\MemberRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class RegisterAMemberHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private MemberRepository $members, private LoginEmailHolders $loginEmailHolders, private Events $events)
    {
    }

    public function __invoke(RegisterAMember $command): void
    {
        $administrator = $this->members->get(new MemberId($command->administratorId));
        $administrator->ensureMayRegisterAMember();
        $roles = array_map(Role::from(...), $command->roles);
        $holder = $this->loginEmailHolders->memberSigningInWith(new Email($command->loginEmail));
        $member = null === $holder || $holder->equals(new MemberId($command->id))
            ? Member::registerBy($administrator, new Newcomer(new MemberId($command->id), new ProfileId($command->profileId), $roles), $command->executedAt)
            : $this->reinstated($holder, $administrator, $roles, $command->executedAt);
        $this->members->save($member);
        $this->publishWhatHappenedTo($member);
    }

    /**
     * Someone signs in with the email: only a member removed from the administrator's account comes back with it. A
     * person who signs in without being a member is refused too.
     *
     * @param list<Role> $roles
     */
    private function reinstated(MemberId $holder, Member $administrator, array $roles, \DateTimeImmutable $at): Member
    {
        try {
            $member = $this->members->get($holder);
        } catch (UnknownMember) {
            throw LoginEmailTaken::byAMember();
        }

        $member->reinstateBy($administrator, $roles, $at);

        return $member;
    }
}
