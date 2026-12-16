<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

/**
 * The opportunities that deal with an organization, as Sales reports them: those won, and those still open with their
 * interlocutor.
 */
final readonly class OrganizationOpportunities
{
    /**
     * @param list<OpportunityId>   $won
     * @param list<OpenOpportunity> $open
     */
    public function __construct(public array $won = [], public array $open = [])
    {
    }
}
