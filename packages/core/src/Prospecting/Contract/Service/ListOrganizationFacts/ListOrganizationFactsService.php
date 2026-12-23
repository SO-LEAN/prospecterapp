<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ListOrganizationFacts;

interface ListOrganizationFactsService
{
    public function __invoke(ListOrganizationFacts $query, ListOrganizationFactsOutput $output): void;
}
