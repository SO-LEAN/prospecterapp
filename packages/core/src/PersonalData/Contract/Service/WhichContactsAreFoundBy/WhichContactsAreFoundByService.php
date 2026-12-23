<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\WhichContactsAreFoundBy;

interface WhichContactsAreFoundByService
{
    public function __invoke(WhichContactsAreFoundBy $query, WhichContactsAreFoundByOutput $output): void;
}
