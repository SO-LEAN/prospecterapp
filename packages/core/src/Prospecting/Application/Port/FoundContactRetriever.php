<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Finds the account's contacts by the beginning of their name, as the member reads them. PersonalData keeps the names
 * and decides whom the member finds (ADR 0217).
 */
interface FoundContactRetriever
{
    /**
     * @return list<ContactId> none for a member who reads the names masked
     */
    public function foundBy(MemberId $reader, string $search): array;
}
