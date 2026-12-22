<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\RebuildExchangeFacts;

/**
 * Keeps again each exchange's fact, as Prospecting gives it from its state (ADR 0217).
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
