<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

final readonly class OpeningExchange
{
    public function __construct(
        public ExchangeId $id,
        public ?OrganizationId $organization,
        public ?ContactId $contact,
    ) {
    }
}
