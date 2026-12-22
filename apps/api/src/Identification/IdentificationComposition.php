<?php

declare(strict_types=1);

namespace App\Identification;

use App\Identification\Input\IdentificationInput;
use App\Identification\Input\PersonCluesInput;
use App\Identification\Resource\CandidateResource;
use App\Identification\Resource\IdentificationResource;
use App\Identification\Resource\IdentificationsResource;
use Prospecter\Core\PersonalData\Application\Identification\Candidate as PersonCandidate;
use Prospecter\Core\PersonalData\Application\Identification\Identification as PersonIdentification;
use Prospecter\Core\PersonalData\Application\Identification\IdentifyPersons\IdentifyPersons;
use Prospecter\Core\PersonalData\Application\Identification\IdentifyPersons\KeptIdentifications as KeptPersonIdentifications;
use Prospecter\Core\PersonalData\Application\Identification\PersonClues;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\CandidateResponse as OrganizationCandidate;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\IdentificationResponse as OrganizationIdentification;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\IdentifyOrganizations;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\KeptOrganizationIdentifications;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Composes which persons and organizations some clues designate (ADR 0173, 0217). Prospecting identifies the
 * organizations first. PersonalData then identifies the persons, each with the candidates of the organization they
 * name by its position, so that their namesakes there come first. The parts are joined by position.
 */
final readonly class IdentificationComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $identifyOrganizations,
        #[Target]
        private QueryHandler $identifyPersons,
    ) {
    }

    public function identify(string $memberId, IdentificationInput $input): IdentificationsResource
    {
        $organizations = new KeptOrganizationIdentifications();
        $this->identifyOrganizations->__invoke(new IdentifyOrganizations($memberId, $input->organizationClues()), $organizations);

        $persons = new KeptPersonIdentifications();
        $this->identifyPersons->__invoke(new IdentifyPersons($memberId, array_map(
            static fn (PersonCluesInput $person): PersonClues => $person->clues(self::candidatesOf($person->organization, $organizations->identifications)),
            $input->persons,
        )), $persons);

        return new IdentificationsResource(array_map(self::resourceOf(...), $persons->identifications), array_map(self::resourceOf(...), $organizations->identifications));
    }

    /**
     * @param list<OrganizationIdentification> $organizations
     *
     * @return list<string> the ids of the organization's candidates at that position, none without one
     */
    private static function candidatesOf(?int $position, array $organizations): array
    {
        $organization = null === $position ? null : $organizations[$position] ?? null;

        return null === $organization ? [] : array_map(static fn (OrganizationCandidate $candidate): string => $candidate->id, $organization->candidates);
    }

    private static function resourceOf(PersonIdentification|OrganizationIdentification $identification): IdentificationResource
    {
        return new IdentificationResource($identification->status, array_map(
            static fn (PersonCandidate|OrganizationCandidate $candidate): CandidateResource => new CandidateResource($candidate->id, $candidate->name),
            $identification->candidates,
        ));
    }
}
