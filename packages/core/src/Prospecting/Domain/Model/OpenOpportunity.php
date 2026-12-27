<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

final readonly class OpenOpportunity
{
    public function __construct(public OpportunityId $id, public ?ContactId $interlocutor = null, public int $revision = 0)
    {
    }
}
