<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Identification\RecognizeCallingContact;

use Prospecter\Core\PersonalData\Application\PersonCard;

final class KeptCallingContacts implements RecognizeCallingContactOutput
{
    /**
     * @var list<PersonCard>
     */
    public private(set) array $contacts;

    /**
     * @param list<PersonCard> $contacts
     */
    public function present(array $contacts): void
    {
        $this->contacts = $contacts;
    }
}
