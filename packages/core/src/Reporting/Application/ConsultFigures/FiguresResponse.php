<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\ConsultFigures;

/**
 * An account's figures: the organizations it prospects, those placed on the map and those still to place, its
 * contacts, the exchanges it keeps, and the exchanges in the requested month.
 */
final readonly class FiguresResponse
{
    public int $unlocatedOrganizations;

    public function __construct(
        public int $activeOrganizations,
        public int $locatedOrganizations,
        public int $contacts,
        public int $exchanges,
        public int $exchangesThisMonth,
    ) {
        $this->unlocatedOrganizations = $activeOrganizations - $locatedOrganizations;
    }

    public static function zero(): self
    {
        return new self(0, 0, 0, 0, 0);
    }
}
