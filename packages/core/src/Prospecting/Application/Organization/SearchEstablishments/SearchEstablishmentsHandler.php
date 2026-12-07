<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchEstablishments;

use Prospecter\Core\Prospecting\Application\OrganizationSheet;
use Prospecter\Core\Prospecting\Application\Port\OrganizationSheetRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Establishment;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Port\EstablishmentDirectory;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;

/**
 * Finds the establishments named like the organization: those of its municipality first, then those anywhere, each
 * once.
 */
final readonly class SearchEstablishmentsHandler implements QueryHandler
{
    public function __construct(
        private OrganizationSheetRetriever $organizationSheetRetriever,
        private EstablishmentDirectory $directory,
    ) {
    }

    public function __invoke(SearchEstablishments $query, SearchEstablishmentsOutput $output): void
    {
        $organization = $this->organizationSheetRetriever->get(new OrganizationId($query->organizationId));

        $output->present(array_values(array_map(FoundEstablishment::of(...), self::eachOnce($this->namedLike($organization)))));
    }

    /**
     * @return list<Establishment>
     */
    private function namedLike(OrganizationSheet $organization): array
    {
        $name = $organization->corporateName;

        if (null === $name) {
            return [];
        }

        $municipalityCode = $organization->municipalityCode;

        return null === $municipalityCode ? $this->directory->named($name) : $this->inItsMunicipalityThenAnywhere($name, $municipalityCode);
    }

    /**
     * The directory may answer one search and refuse the other, when it limits the requests: the establishments of the
     * search it answered are still worth proposing.
     *
     * @return list<Establishment>
     */
    private function inItsMunicipalityThenAnywhere(string $name, string $municipalityCode): array
    {
        try {
            $inItsMunicipality = $this->directory->namedIn($name, $municipalityCode);
        } catch (\RuntimeException) {
            return $this->directory->named($name);
        }

        try {
            return [...$inItsMunicipality, ...$this->directory->named($name)];
        } catch (\RuntimeException) {
            return $inItsMunicipality;
        }
    }

    /**
     * @param list<Establishment> $establishments
     *
     * @return array<string, Establishment>
     */
    private static function eachOnce(array $establishments): array
    {
        $once = [];

        foreach ($establishments as $establishment) {
            $once[$establishment->siret->value] ??= $establishment;
        }

        return $once;
    }
}
