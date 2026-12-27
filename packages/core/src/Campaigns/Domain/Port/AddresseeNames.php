<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Port;

use Prospecter\Core\Campaigns\Domain\Exception\UnknownContact;
use Prospecter\Core\Campaigns\Domain\Model\AddresseeName;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface AddresseeNames
{
    /**
     * @throws UnknownContact
     */
    public function nameOf(MemberId $reader, ContactId $contact): AddresseeName;
}
