<?php

declare(strict_types=1);

namespace App\Sales\AntiCorruption;

use Prospecter\Core\Accounts\Contract\Service\ViewMembers\KeptMembers;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembers;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembersService;
use Prospecter\Core\Sales\Domain\Exception\UnknownMember;
use Prospecter\Core\Sales\Domain\Port\Sellers;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Anticorruption layer (ADR 0045, 0089, 0263). Sales learns from Accounts the account of a member who sells. It asks
 * about a set of one.
 */
final readonly class AccountsSellers implements Sellers
{
    public function __construct(private ViewMembersService $viewMembersService)
    {
    }

    public function accountOf(MemberId $member): AccountId
    {
        $kept = new KeptMembers();
        ($this->viewMembersService)(new ViewMembers([$member->value]), $kept);

        return new AccountId(($kept->members[$member->value] ?? throw UnknownMember::identifiedBy($member))->accountId);
    }
}
