<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\WhichEmailsHaveTheseContacts;

final class KeptEmailsOfContacts implements WhichEmailsHaveTheseContactsOutput
{
    /**
     * @var array<string, ?string>
     */
    public private(set) array $emails = [];

    /**
     * @param array<string, ?string> $emails
     */
    public function present(array $emails): void
    {
        $this->emails = $emails;
    }
}
