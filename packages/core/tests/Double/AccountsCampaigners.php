<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Contract\Service\ViewMembers\KeptMembers;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\MemberResponse;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembers;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembersService;
use Prospecter\Core\Campaigns\Domain\Exception\UnknownMember;
use Prospecter\Core\Campaigns\Domain\Port\Campaigners;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

/**
 * The API's anticorruption layer, with the same code. Campaigns learns from Accounts the account of a member who runs
 * campaigns, and the language they write in. It asks about a set of one.
 */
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
