<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\WhichEmailsHaveTheseContacts;

interface WhichEmailsHaveTheseContactsOutput
{
    /**
     * @param array<string, ?string> $emails keyed by contact id, null for a contact without one; a contact the member
     *                                       does not read unmasked is absent
     */
    public function present(array $emails): void;
}
