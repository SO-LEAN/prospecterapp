<?php

declare(strict_types=1);

namespace App\Organizations\Resource;

/** The tags an organization carries in the list, written with their `#` (ADR 0142). */
final readonly class TagsOfOrganizationResource
{
    /**
     * @param list<string> $own       put on it by hand, sorted by name
     * @param list<string> $automatic set by Prospecter from where it is: the big city, then its department and its region
     */
    public function __construct(
        public array $own,
        public array $automatic,
    ) {
    }

    public static function none(): self
    {
        return new self([], []);
    }
}
