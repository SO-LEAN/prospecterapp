<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\NameContacts;

final class KeptContactNames implements NameContactsOutput
{
    /**
     * @var list<ContactNameResponse>
     */
    public private(set) array $names = [];

    public function present(array $names): void
    {
        $this->names = $names;
    }
}
