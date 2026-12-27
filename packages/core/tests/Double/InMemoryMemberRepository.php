<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Repository\MemberRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class InMemoryMemberRepository implements MemberRepository
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function get(MemberId $id): Member
    {
        return $this->database->member((string) $id) ?? throw UnknownMember::identifiedBy($id);
    }

    public function save(Member $member): void
    {
        $this->database->storeMember($member);
    }

    public function isAdministeredByAnotherThan(AccountId $account, MemberId $member): bool
    {
        return array_any($this->database->membersOf($account->value), static fn (Member $other): bool => !$other->id()->equals($member) && $other->administers());
    }
}
