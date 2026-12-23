<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\WhichContactsHaveTheseEmails;

final class KeptContactsByEmail implements WhichContactsHaveTheseEmailsOutput
{
    /**
     * @var array<string, string>
     */
    public private(set) array $contacts = [];

    /**
     * @param array<string, string> $contacts
     */
    public function present(array $contacts): void
    {
        $this->contacts = $contacts;
    }
}
