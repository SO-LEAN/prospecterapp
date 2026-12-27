<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\WhichContactsHaveTheseEmails;

interface WhichContactsHaveTheseEmailsOutput
{
    /**
     * @param array<string, string> $contacts contact ids keyed by the address in lower case; an address that no contact
     *                                        has is absent
     */
    public function present(array $contacts): void;
}
