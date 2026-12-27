<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Contract\Service\WhichOrganizationsCarryTheseTags;

interface WhichOrganizationsCarryTheseTagsService
{
    public function __invoke(WhichOrganizationsCarryTheseTags $query, WhichOrganizationsCarryTheseTagsOutput $output): void;
}
