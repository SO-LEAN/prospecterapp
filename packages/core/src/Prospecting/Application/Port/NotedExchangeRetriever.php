<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Domain\Model\ExchangeFingerprint;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads which exchange an account logged under a fingerprint, without restoring it (ADR 0088, 0166).
 */
interface NotedExchangeRetriever
{
    /**
     * @return string|null the id of the exchange the account logged under this fingerprint, whether erased since or
     *                     not; none when the account logged none
     */
    public function fingerprintedAs(AccountId $accountId, ExchangeFingerprint $fingerprint): ?string;
}
