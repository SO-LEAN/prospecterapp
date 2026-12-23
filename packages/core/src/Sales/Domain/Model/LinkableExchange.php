<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

final readonly class LinkableExchange
{
    /**
     * @param list<OrganizationId> $organizations
     */
    public function __construct(
        public ExchangeId $id,
        public array $organizations,
    ) {
    }
}
