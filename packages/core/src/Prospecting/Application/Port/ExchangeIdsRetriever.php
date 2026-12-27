<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface ExchangeIdsRetriever
{
    /**
     * @return list<string>
     */
    public function withContact(ContactId $contact, AccountId $accountId): array;

    /**
     * @return list<string>
     */
    public function keptFor(OrganizationId $organization): array;
}
