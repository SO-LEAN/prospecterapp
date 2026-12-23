<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\WhichAreContacts;

interface WhichAreContactsOutput
{
    /**
     * @param list<string> $personIds the account's contacts among the persons asked
     */
    public function present(array $personIds): void;
}
