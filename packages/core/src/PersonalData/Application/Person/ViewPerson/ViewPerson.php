<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Person\ViewPerson;

final readonly class ViewPerson
{
    public function __construct(
        public string $readerId,
        public string $id,
    ) {
    }
}
