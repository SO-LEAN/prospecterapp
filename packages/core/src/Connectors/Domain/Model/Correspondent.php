<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

use Prospecter\Core\Connectors\Domain\Port\ContactCorrespondents;
use Prospecter\Core\Connectors\Domain\Port\OrganizationCorrespondents;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class Correspondent
{
    private function __construct(
        public ?ContactId $contact,
        public ?OrganizationId $organization,
    ) {
    }

    public static function havingTheAddress(Email $address, AccountId $accountId, ContactCorrespondents $contacts, OrganizationCorrespondents $organizations): ?self
    {
        $contact = $contacts->withEmail($accountId, $address);
        if (null !== $contact) {
            return new self($contact, null);
        }

        $organization = $organizations->withEmail($accountId, $address);

        return null === $organization ? null : new self(null, $organization);
    }
}
