<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\RebuildExchangeFacts;

final readonly class RebuildExchangeFacts
{
    /**
     * @param string|null $accountId null for every account
     */
    public function __construct(public ?string $accountId)
    {
    }
}
