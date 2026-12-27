<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\NameContacts;

interface NameContactsService
{
    public function __invoke(NameContacts $query, NameContactsOutput $output): void;
}
