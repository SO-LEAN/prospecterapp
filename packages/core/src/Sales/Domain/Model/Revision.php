<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

/**
 * What a member corrects in an opportunity: everything it carries except the organization it deals with and the
 * exchange it was opened from, and the notes they write on it.
 */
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
