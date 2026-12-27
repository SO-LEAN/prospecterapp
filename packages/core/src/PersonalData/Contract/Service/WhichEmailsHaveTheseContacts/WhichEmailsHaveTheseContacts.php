<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\WhichEmailsHaveTheseContacts;

final readonly class WhichEmailsHaveTheseContacts
{
    /**
     * @param list<string> $contactIds
     */
    public function __construct(
        public string $readerId,
        public array $contactIds,
    ) {
    }
}
