<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\RebuildExchangeFacts;

/**
 * Keeps each exchange's fact again, as Prospecting's state gives it (ADR 0217).
 */
final readonly class RebuildExchangeFacts
{
    /**
     * @param string|null $accountId the account to rebuild, or null for every account
     */
    public function __construct(public ?string $accountId)
    {
    }
}
