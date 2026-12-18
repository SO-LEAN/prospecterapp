<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Contract\Service\WhichOrganizationsCarryTheseTags;

/**
 * The service Campaigns offers the other contexts (ADR 0045, 0089). It refuses a selection of tags that Campaigns does
 * not accept: none, more than five, or one that makes no tag.
 */
interface WhichOrganizationsCarryTheseTagsService
{
    public function __invoke(WhichOrganizationsCarryTheseTags $query, WhichOrganizationsCarryTheseTagsOutput $output): void;
}
