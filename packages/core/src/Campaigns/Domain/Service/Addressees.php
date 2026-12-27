<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Service;

use Prospecter\Core\Campaigns\Domain\Exception\UnknownContact;
use Prospecter\Core\Campaigns\Domain\Model\Addressee;
use Prospecter\Core\Campaigns\Domain\Model\AddresseeOrganization;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Port\AddresseeNames;
use Prospecter\Core\Campaigns\Domain\Port\AddresseeOrganizations;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class Addressees
{
    public function __construct(
        private AddresseeNames $names,
        private AddresseeOrganizations $organizations,
    ) {
    }

    /**
     * @throws UnknownContact
     */
    public function addressee(AccountId $accountId, MemberId $reader, ContactId $contact): Addressee
    {
        $named = $this->names->nameOf($reader, $contact);
        $organization = AddresseeOrganization::shownAmong($this->organizations->of($accountId, $contact));

        return new Addressee($named->firstName, $named->lastName, $named->title, $organization?->name, $named->jobTitle);
    }
}
