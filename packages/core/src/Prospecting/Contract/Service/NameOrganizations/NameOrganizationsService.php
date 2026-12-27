<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\NameOrganizations;

interface NameOrganizationsService
{
    public function __invoke(NameOrganizations $query, NameOrganizationsOutput $output): void;
}
