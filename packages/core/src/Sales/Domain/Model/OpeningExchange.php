<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

/**
 * An exchange an opportunity is opened from, as Prospecting holds it: the first organization that keeps it, and the
 * contact it was with. An exchange with a contact to attach is kept by no organization (ADR 0146).
 */
final readonly class OpeningExchange
{
    public function __construct(
        public ExchangeId $id,
        public ?OrganizationId $organization,
        public ?ContactId $contact,
    ) {
    }
}
