<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Port\ProspectedOrganizationsRetriever;

final readonly class InMemoryProspectedOrganizationsRetriever implements ProspectedOrganizationsRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function all(): iterable
    {
        foreach ($this->database->organizations() as $organization) {
            yield $organization->id()->value => $organization->accountId()->value;
        }
    }
}
