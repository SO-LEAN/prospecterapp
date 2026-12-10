<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\NameOrganizations;

/**
 * A service Prospecting offers the other contexts (ADR 0045, 0089, 0263). It refuses nothing. Its answer leaves out an
 * organization the account does not prospect.
 */
interface NameOrganizationsService
{
    public function __invoke(NameOrganizations $query, NameOrganizationsOutput $output): void;
}
