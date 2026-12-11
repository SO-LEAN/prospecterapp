<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Port\ProspectedOrganizationsRetriever;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Scans the items `ORGANIZATION#<id>` / `ORGANIZATION` that `DynamoOrganizationRepository` writes.
 */
final readonly class DynamoProspectedOrganizationsRetriever implements ProspectedOrganizationsRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function all(): iterable
    {
        foreach ($this->prospectingTable->scan(OrganizationKeys::organization('')) as $item) {
            if (OrganizationKeys::ORGANIZATION === $item['SK']) {
                $organization = Typed::document($item['organization']);

                yield Typed::string($organization['id']) => Typed::string($organization['accountId']);
            }
        }
    }
}
