<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\ViewContactsIntents;

final class KeptContactsIntents implements ViewContactsIntentsOutput
{
    /**
     * @var list<string>
     */
    public private(set) array $possibleIntents;

    public function present(array $possibleIntents): void
    {
        $this->possibleIntents = $possibleIntents;
    }
}
