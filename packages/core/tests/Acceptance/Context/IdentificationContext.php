<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\PersonalData\Application\Identification\Candidate as PersonCandidate;
use Prospecter\Core\PersonalData\Application\Identification\Identification as PersonIdentification;
use Prospecter\Core\PersonalData\Application\Identification\IdentifyPersons\IdentifyPersons;
use Prospecter\Core\PersonalData\Application\Identification\IdentifyPersonsAndOrganizations\IdentifyPersonsAndOrganizations;
use Prospecter\Core\PersonalData\Application\Identification\IdentifyPersonsAndOrganizations\PersonAtOrganization;
use Prospecter\Core\PersonalData\Application\Identification\OrganizationClues as PersonalDataOrganizationClues;
use Prospecter\Core\PersonalData\Application\Identification\PersonClues;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\CandidateResponse;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\IdentificationResponse;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\IdentifyOrganizations;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\OrganizationClues;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Tests\Core\Acceptance\Expect;

/**
 * The AI gives organizations and persons as it sees them. Each one is known, new, or to confirm among candidates.
 */
final class IdentificationContext implements Context
{
    use SharesTheScenario;

    private const array STATUSES = [IdentificationResponse::KNOWN => 'connue', IdentificationResponse::NEW => 'nouvelle', IdentificationResponse::TO_CONFIRM => 'à confirmer'];
    private const string LIST_SEPARATOR = ', ';

    /** @var list<array{statut: string, candidates: string}>|null */
    private ?array $identified = null;

    /** @var list<array{statut: string, candidates: string}>|null */
    private ?array $identifiedOrganizations = null;

    /** @var list<array<string, string>> the organizations to identify with the persons, as the table gives them */
    private array $toIdentify = [];

    #[When('j\'identifie les organisations :')]
    public function iIdentifyOrganizations(TableNode $table): void
    {
        $clues = array_map(self::organizationClues(...), $table->getColumnsHash());
        $identifications = $this->application->identifyOrganizations(new IdentifyOrganizations($this->application->signedIn(), $clues));
        $this->identifiedOrganizations = null === $identifications ? null : array_map($this->describedOrganization(...), $identifications);
    }

    #[When('j\'identifie les personnes :')]
    public function iIdentifyPersons(TableNode $table): void
    {
        $clues = array_map($this->personClues(...), $table->getColumnsHash());
        $identifications = $this->application->identifyPersons(new IdentifyPersons($this->application->signedIn(), $clues));
        $this->identified = null === $identifications ? null : array_map(self::described(...), $identifications);
    }

    #[Given('les organisations à identifier :')]
    public function theOrganizationsToIdentify(TableNode $table): void
    {
        $this->toIdentify = $table->getColumnsHash();
    }

    /**
     * Each person names the organization they work for by its rank in the table, from 1.
     */
    #[When('j\'identifie avec elles les personnes :')]
    public function iIdentifyThePersonsWithThem(TableNode $table): void
    {
        $persons = array_map(fn (array $row): PersonAtOrganization => new PersonAtOrganization($this->personClues($row), '' === $row['organisation'] ? null : (int) $row['organisation'] - 1), $table->getColumnsHash());
        $organizations = array_map(static fn (array $row): PersonalDataOrganizationClues => new PersonalDataOrganizationClues(name: self::orNone($row['nom'] ?? '')), $this->toIdentify);
        $identified = $this->application->identifyPersonsAndOrganizations(new IdentifyPersonsAndOrganizations($this->application->signedIn(), $persons, $organizations));
        $this->identified = null === $identified ? null : array_map(self::described(...), $identified->persons);
        $this->identifiedOrganizations = null === $identified ? null : array_map(self::described(...), $identified->organizations);
    }

    #[Then('les personnes sont identifiées :')]
    public function thePersonsAreIdentified(TableNode $table): void
    {
        Expect::same($table->getColumnsHash(), $this->identified);
    }

    #[Then('les organisations sont identifiées :')]
    public function theOrganizationsAreIdentified(TableNode $table): void
    {
        Expect::same($table->getColumnsHash(), $this->identifiedOrganizations);
    }

    /**
     * @param array<string, string> $row
     */
    private static function organizationClues(array $row): OrganizationClues
    {
        return new OrganizationClues(
            name: self::orNone($row['nom'] ?? ''),
            siret: self::orNone($row['SIRET'] ?? ''),
            links: self::listOf($row['liens'] ?? ''),
            website: self::orNone($row['site web'] ?? ''),
            emails: self::listOf($row['e-mails'] ?? ''),
            city: self::orNone($row['ville'] ?? ''),
        );
    }

    /**
     * @param array<string, string> $row
     */
    private function personClues(array $row): PersonClues
    {
        return new PersonClues(
            firstName: self::orNone($row['prénom'] ?? ''),
            lastName: self::orNone($row['nom'] ?? ''),
            links: self::listOf($row['liens'] ?? ''),
            emails: self::listOf($row['e-mails'] ?? ''),
            phoneNumbers: self::listOf($row['téléphones'] ?? ''),
            organizationIds: array_map(fn (string $name): string => $this->scenario->organizationNamed($name)->id()->value, self::listOf($row['organisations'] ?? '')),
        );
    }

    private static function orNone(string $value): ?string
    {
        return '' === $value ? null : $value;
    }

    /**
     * @return list<string>
     */
    private static function listOf(string $values): array
    {
        return '' === $values ? [] : explode(self::LIST_SEPARATOR, $values);
    }

    /**
     * @return array{statut: string, candidates: string}
     */
    private function describedOrganization(IdentificationResponse $identification): array
    {
        return [
            'statut' => self::STATUSES[$identification->status],
            'candidates' => implode(self::LIST_SEPARATOR, array_map($this->candidateOrganization(...), $identification->candidates)),
        ];
    }

    /**
     * A candidate whose id is not the id of the organization it names shows both, so that the comparison fails.
     */
    private function candidateOrganization(CandidateResponse $candidate): string
    {
        $designated = $this->application->organizations->get(new OrganizationId($candidate->id))->fullName();

        return $designated === $candidate->name ? $candidate->name : sprintf('%s (the id of %s)', $candidate->name, $designated);
    }

    /**
     * @return array{statut: string, candidates: string}
     */
    private static function described(PersonIdentification $identification): array
    {
        return [
            'statut' => self::STATUSES[$identification->status],
            'candidates' => implode(self::LIST_SEPARATOR, array_map(static fn (PersonCandidate $candidate): string => $candidate->name, $identification->candidates)),
        ];
    }
}
