<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Identification\IdentifyOrganizations;

use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\IdentificationResponse;

/**
 * The organizations as the client sees them, each next to the account's organizations its clues may designate.
 */
final readonly class IdentifiedOrganizations
{
    /**
     * @param list<MatchedClues> $matches in the clues' order
     */
    public function __construct(private array $matches)
    {
    }

    /**
     * @return list<IdentificationResponse> in the clues' order
     */
    #[\NoDiscard]
    public function published(): array
    {
        return array_map(static fn (MatchedClues $match): IdentificationResponse => $match->published(), $this->matches);
    }
}
