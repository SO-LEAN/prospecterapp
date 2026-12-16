<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

/**
 * An opportunity still open with an organization, as Sales last reported it: its interlocutor, when it has one, and
 * the revision of the facts that named them.
 */
final readonly class OpenOpportunity
{
    public function __construct(public OpportunityId $id, public ?ContactId $interlocutor = null, public int $revision = 0)
    {
    }
}
