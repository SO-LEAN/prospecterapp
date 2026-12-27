<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Person\ViewPersons;

use Prospecter\Core\PersonalData\Application\PersonCard;

final class KeptPersons implements ViewPersonsOutput
{
    /**
     * @var array<string, PersonCard>
     */
    public private(set) array $persons;

    /**
     * @param array<string, PersonCard> $persons keyed by person id
     */
    public function present(array $persons): void
    {
        $this->persons = $persons;
    }
}
