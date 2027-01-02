<?php

declare(strict_types=1);

namespace App\Connectors\AntiCorruption;

use Prospecter\Core\Accounts\Contract\Service\ViewMembers\KeptMembers;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembers;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembersService;
use Prospecter\Core\Connectors\Domain\Exception\UnknownMember;
use Prospecter\Core\Connectors\Domain\Model\Member;
use Prospecter\Core\Connectors\Domain\Port\AccountMembers;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

/**
 * Anticorruption layer (ADR 0045, 0089, 0223).
 */
final readonly class AccountsMembers implements AccountMembers
{
    public function __construct(private ViewMembersService $viewMembersService)
    {
    }

    public function get(MemberId $member): Member
    {
        $kept = new KeptMembers();
        ($this->viewMembersService)(new ViewMembers([$member->value]), $kept);
        $viewed = $kept->members[$member->value] ?? throw UnknownMember::identifiedBy($member);

        return new Member($member, new AccountId($viewed->accountId), $viewed->administers, $viewed->reminderMinutesBefore, $viewed->readsPersonalData, $viewed->personId, Language::ofChoice($viewed->language));
    }
}
