<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Port\SubsidiaryIdsRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;

/**
 * The DynamoDB retriever in the scenarios. It reads the ids of the organizations attached to the holding, without their
 * getters.
 */
final readonly class InMemorySubsidiaryIdsRetriever implements SubsidiaryIdsRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function of(OrganizationId $holding): array
    {
        $subsidiaries = array_filter($this->database->organizations(), static fn (Organization $organization): bool => StateOf::the($organization)->objectOrNull('holdingId', OrganizationId::class)?->equals($holding) ?? false);

        return array_values(array_map(static fn (Organization $subsidiary): string => $subsidiary->id()->value, $subsidiaries));
    }
}
