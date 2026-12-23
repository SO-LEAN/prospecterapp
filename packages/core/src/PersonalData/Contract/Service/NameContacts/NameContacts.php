<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\NameContacts;

final readonly class NameContacts
{
    /**
     * @param list<string> $personIds
     */
    public function __construct(
        public string $readerId,
        public array $personIds,
    ) {
    }
}
