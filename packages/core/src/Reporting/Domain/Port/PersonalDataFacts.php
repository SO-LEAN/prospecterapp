<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Domain\Port;

use Prospecter\Core\Reporting\Domain\Model\ContactFact;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface PersonalDataFacts
{
    /**
     * @return iterable<ContactFact>
     */
    public function contactsOf(AccountId $accountId): iterable;
}
