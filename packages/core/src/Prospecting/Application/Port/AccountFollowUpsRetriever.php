<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Organization\AccountFollowUps;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface AccountFollowUpsRetriever
{
    public function of(AccountId $accountId): AccountFollowUps;
}
