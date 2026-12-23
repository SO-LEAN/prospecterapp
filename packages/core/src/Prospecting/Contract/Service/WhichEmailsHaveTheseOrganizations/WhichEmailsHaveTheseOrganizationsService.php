<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichEmailsHaveTheseOrganizations;

interface WhichEmailsHaveTheseOrganizationsService
{
    public function __invoke(WhichEmailsHaveTheseOrganizations $query, WhichEmailsHaveTheseOrganizationsOutput $output): void;
}
