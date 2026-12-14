<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

/**
 * An exchange a member may link to an opportunity, as Prospecting holds it: the organizations it is kept for. Those
 * are the organizations its contact was part of when it was logged, or the organization itself. An exchange with a
 * contact to attach is kept for none (ADR 0146).
 */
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
