<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Contract\Service\WhichOrganizationsCarryTheseTags;

/** Refuses a selection of no tag, of more than five, or with a text that makes no tag. */
interface WhichOrganizationsCarryTheseTagsService
{
    public function __invoke(WhichOrganizationsCarryTheseTags $query, WhichOrganizationsCarryTheseTagsOutput $output): void;
}
