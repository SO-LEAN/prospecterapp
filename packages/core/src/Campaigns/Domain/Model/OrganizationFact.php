<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class OrganizationFact implements Fact
{
    /**
     * @param list<ContactId> $contacts
     */
    public function __construct(
        public AccountId $accountId,
        public OrganizationId $id,
        public int $revision,
        public bool $present,
        public array $contacts,
        public Locality $locality,
    ) {
    }
}
