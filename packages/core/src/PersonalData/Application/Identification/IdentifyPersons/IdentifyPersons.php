<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Identification\IdentifyPersons;

use Prospecter\Core\PersonalData\Application\Identification\PersonClues;

final readonly class IdentifyPersons
{
    /**
     * @param list<PersonClues> $clues
     */
    public function __construct(
        public string $readerId,
        public array $clues,
    ) {
    }
}
