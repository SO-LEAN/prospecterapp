<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Port\SubsidiaryIdsRetriever;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the subsidiaries' ids from the index `DynamoOrganizationRepository` writes: `GSI2` lists an organization by
 * its holding. It restores no organization (ADR 0088).
 */
final readonly class DynamoSubsidiaryIdsRetriever implements SubsidiaryIdsRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function of(OrganizationId $holding): array
    {
        $subsidiaries = $this->prospectingTable->query(OrganizationKeys::holding($holding->value), Table::BY_GSI2);

        return array_map(static fn (array $subsidiary): string => Typed::string($subsidiary['GSI2SK']), $subsidiaries);
    }
}
