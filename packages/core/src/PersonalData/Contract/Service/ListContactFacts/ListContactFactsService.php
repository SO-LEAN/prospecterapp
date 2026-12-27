<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\ListContactFacts;

interface ListContactFactsService
{
    public function __invoke(ListContactFacts $query, ListContactFactsOutput $output): void;
}
