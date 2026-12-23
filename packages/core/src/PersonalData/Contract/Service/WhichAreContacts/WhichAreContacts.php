<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\WhichAreContacts;

final readonly class WhichAreContacts
{
    /**
     * @param list<string> $personIds
     */
    public function __construct(
        public array $personIds,
        public string $accountId,
    ) {
    }
}
