<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\WhichContactsAreFoundBy;

interface WhichContactsAreFoundByOutput
{
    /**
     * @param list<string> $contactIds none for a member who may not find them
     */
    public function present(array $contactIds): void;
}
