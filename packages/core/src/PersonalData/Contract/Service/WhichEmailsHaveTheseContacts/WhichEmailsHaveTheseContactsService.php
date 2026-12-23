<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\WhichEmailsHaveTheseContacts;

interface WhichEmailsHaveTheseContactsService
{
    public function __invoke(WhichEmailsHaveTheseContacts $query, WhichEmailsHaveTheseContactsOutput $output): void;
}
