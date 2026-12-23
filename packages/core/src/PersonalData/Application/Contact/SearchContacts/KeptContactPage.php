<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\SearchContacts;

use Prospecter\Core\PersonalData\Application\Contact\ContactPage;

final class KeptContactPage implements SearchContactsOutput
{
    public private(set) ContactPage $page;

    public function present(ContactPage $page): void
    {
        $this->page = $page;
    }
}
