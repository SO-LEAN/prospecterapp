<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Contract\Service\ViewMembers\KeptMembers;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembers;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembersService;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownProspector;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

/**
 * The API's anticorruption layer, in the scenarios (ADR 0045, 0089). Prospecting knows prospectors, and Accounts
 * publishes its members.
 */
final readonly class AccountsProspectors implements Prospectors
{
    public function __construct(private ViewMembersService $viewMembersService)
    {
    }

    public function prospectorFrom(MemberId $id): Prospector
    {
        $kept = new KeptMembers();
        ($this->viewMembersService)(new ViewMembers([$id->value]), $kept);
        $member = $kept->members[$id->value] ?? throw UnknownProspector::identifiedBy($id);

        return new Prospector($id, new AccountId($member->accountId), $member->readsPersonalData, Language::ofChoice($member->language));
    }

    /**
     * @param list<MemberId> $ids
     */
    public function prospectorsFrom(array $ids): array
    {
        $kept = new KeptMembers();
        ($this->viewMembersService)(new ViewMembers(array_map(static fn (MemberId $id): string => $id->value, $ids)), $kept);
        $known = array_filter($ids, static fn (MemberId $id): bool => isset($kept->members[$id->value]));

        return array_values(array_map(static fn (MemberId $id): Prospector => new Prospector($id, new AccountId($kept->members[$id->value]->accountId), $kept->members[$id->value]->readsPersonalData, Language::ofChoice($kept->members[$id->value]->language)), $known));
    }
}
