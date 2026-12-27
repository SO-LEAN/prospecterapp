<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Domain\Model\ExchangeFingerprint;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface NotedExchangeRetriever
{
    /**
     * @return string|null erased since or not
     */
    public function fingerprintedAs(AccountId $accountId, ExchangeFingerprint $fingerprint): ?string;
}
