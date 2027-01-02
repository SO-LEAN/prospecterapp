<?php

declare(strict_types=1);

namespace App\Campaigns\AntiCorruption;

use Prospecter\Core\Accounts\Contract\Service\ViewMembers\KeptMembers;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\MemberResponse;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembers;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembersService;
use Prospecter\Core\Campaigns\Domain\Exception\UnknownMember;
use Prospecter\Core\Campaigns\Domain\Port\Campaigners;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

final readonly class AccountsCampaigners implements Campaigners
{
    public function __construct(private ViewMembersService $viewMembersService)
    {
    }

    public function accountOf(MemberId $member): AccountId
    {
        return new AccountId($this->memberOf($member)->accountId);
    }

    public function languageOf(MemberId $member): Language
    {
        return Language::ofChoice($this->memberOf($member)->language);
    }

    /**
     * @throws UnknownMember
     */
    private function memberOf(MemberId $member): MemberResponse
    {
        $kept = new KeptMembers();
        ($this->viewMembersService)(new ViewMembers([$member->value]), $kept);

        return $kept->members[$member->value] ?? throw UnknownMember::identifiedBy($member);
    }
}
