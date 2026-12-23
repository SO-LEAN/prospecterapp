<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

final readonly class Revision
{
    public function __construct(
        public OpportunityName $name,
        public ?OrganizationId $endClient,
        public ?ContactId $interlocutor,
        public Engagement $engagement,
        public ?string $notes,
    ) {
    }
}
