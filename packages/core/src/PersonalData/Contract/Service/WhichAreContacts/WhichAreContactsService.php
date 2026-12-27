<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\WhichAreContacts;

interface WhichAreContactsService
{
    public function __invoke(WhichAreContacts $query, WhichAreContactsOutput $output): void;
}
