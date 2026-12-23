<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations;

interface IdentifyOrganizationsService
{
    public function __invoke(IdentifyOrganizations $query, IdentifyOrganizationsOutput $output): void;
}
