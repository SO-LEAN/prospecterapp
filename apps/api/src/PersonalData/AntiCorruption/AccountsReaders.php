<?php

declare(strict_types=1);

namespace App\PersonalData\AntiCorruption;

use Prospecter\Core\Accounts\Contract\Service\ViewMembers\KeptMembers;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembers;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembersService;
use Prospecter\Core\PersonalData\Domain\Exception\UnknownReader;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\Reader;
use Prospecter\Core\PersonalData\Domain\Port\Readers;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Anticorruption layer (ADR 0045, 0089). PersonalData knows readers. Accounts publishes its members.
 */
final readonly class AccountsReaders implements Readers
{
    public function __construct(private ViewMembersService $viewMembersService)
    {
    }

    public function readerFrom(MemberId $id): Reader
    {
        $kept = new KeptMembers();
        ($this->viewMembersService)(new ViewMembers([$id->value]), $kept);
        $member = $kept->members[$id->value] ?? throw UnknownReader::identifiedBy($id);

        return new Reader($id, new AccountId($member->accountId), new PersonId($member->personId), $member->readsPersonalData);
    }
}
