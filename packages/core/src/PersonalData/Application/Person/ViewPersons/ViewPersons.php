<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Person\ViewPersons;

final readonly class ViewPersons
{
    /**
     * @param list<string> $ids
     */
    public function __construct(
        public string $readerId,
        public array $ids,
    ) {
    }
}
