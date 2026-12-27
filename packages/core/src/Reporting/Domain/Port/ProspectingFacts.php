<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Domain\Port;

use Prospecter\Core\Reporting\Domain\Model\ExchangeFact;
use Prospecter\Core\Reporting\Domain\Model\OrganizationFact;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface ProspectingFacts
{
    /**
     * @return iterable<OrganizationFact>
     */
    public function organizationsOf(AccountId $accountId): iterable;

    /**
     * @return iterable<ExchangeFact>
     */
    public function exchangesOf(AccountId $accountId): iterable;
}
