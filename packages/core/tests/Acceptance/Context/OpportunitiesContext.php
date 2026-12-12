<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunities\ConsultOpportunities;
use Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunities\OpportunityInList;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Opportunity\StageInSheet;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Acceptance\Vocabulary;

/**
 * The opportunities of an organization or of a contact, open or closed (ADR 0263).
 */
final class OpportunitiesContext implements Context
{
    use SharesTheScenario;

    private const array STAGES = [
        'discovery' => 'Découverte',
        'qualification' => 'Qualification',
        'proposal' => 'Proposition',
        'clientInterviews' => 'Entretiens client',
        'negotiation' => 'Négociation',
    ];

    /**
     * @var list<OpportunityInList>|null
     */
    private ?array $opportunities = null;

    #[When('je consulte les opportunités de l\'organisation :organization')]
    public function iConsultTheOrganizationsOpportunities(string $organization): void
    {
        $this->opportunities = $this->application->consultOpportunities(new ConsultOpportunities($this->scenario->me()->id()->value, organizationId: $this->scenario->idOf($organization)));
    }

    #[When('je consulte les opportunités du contact :contact')]
    public function iConsultTheContactsOpportunities(string $contact): void
    {
        $this->opportunities = $this->application->consultOpportunities(new ConsultOpportunities($this->scenario->me()->id()->value, contactId: $this->scenario->contactIdOf($contact)->value));
    }

    #[When('un prospecteur de :account consulte les opportunités du contact :contact')]
    public function aProspectorOfConsultsTheContactsOpportunities(string $account, string $contact): void
    {
        $prospector = $this->scenario->aMemberOf('le prospecteur de '.$account, $account, Role::User, Role::Prospector)->id()->value;
        $this->opportunities = $this->application->consultOpportunities(new ConsultOpportunities($prospector, contactId: $this->scenario->contactIdOf($contact)->value));
    }

    #[Then('je vois les opportunités :names')]
    public function iSeeTheOpportunities(string $names): void
    {
        Expect::same(explode(', ', $names), array_map(static fn (OpportunityInList $shown): string => $shown->opportunity->name, $this->consulted()));
    }

    /**
     * Each stage it entered, then how it was closed.
     */
    #[Then('dans la liste, la frise de :name montre :')]
    public function inTheListTheTimelineShows(string $name, TableNode $table): void
    {
        $opportunity = $this->listed($name);
        $shown = array_map(static fn (StageInSheet $entry): array => ['étape' => self::STAGES[$entry->stage], 'depuis' => Vocabulary::describeFrenchMoment($entry->enteredAt)], $opportunity->stages);
        if (null !== $opportunity->closedAt) {
            $shown[] = ['étape' => 'won' === $opportunity->outcome ? 'Gagnée' : 'Perdue', 'depuis' => Vocabulary::describeFrenchMoment($opportunity->closedAt)];
        }

        Expect::same(array_map(static fn (array $row): array => ['étape' => $row['étape'], 'depuis' => Vocabulary::describeFrenchMoment(Vocabulary::frenchMoment($row['depuis']))], $table->getColumnsHash()), $shown);
    }

    #[Then('dans la liste, :name vient de l\'échange avec :contact')]
    public function inTheListItComesFromTheExchange(string $name, string $contact): void
    {
        $exchanges = $this->application->exchanges->withContact($this->scenario->contactIdOf($contact), $this->scenario->me()->accountId());

        Expect::same(array_map(static fn (Exchange $exchange): string => $exchange->id()->value, $exchanges), [$this->listed($name)->openedFromExchangeId]);
    }

    #[Then('dans la liste, :name vient de :organization')]
    public function inTheListItComesThrough(string $name, string $organization): void
    {
        $shown = $this->shown($name);

        Expect::same([$this->scenario->idOf($organization), $organization], [$shown->viaOrganizationId, $shown->viaOrganizationName]);
    }

    #[Then('dans la liste, :name vient de :organization, désormais nommée :current')]
    public function inTheListItComesThroughTheRenamed(string $name, string $organization, string $current): void
    {
        $shown = $this->shown($name);

        Expect::same([$this->scenario->idOf($organization), $current, $current], [$shown->viaOrganizationId, $shown->viaOrganizationName, $shown->opportunity->organizationName]);
    }

    #[Then('dans la liste, le client final de :name s\'appelle :current')]
    public function inTheListTheEndClientIsNamed(string $name, string $current): void
    {
        Expect::same($current, $this->listed($name)->endClientName);
    }

    #[Then('dans la liste, :name ne vient d\'aucune autre organisation')]
    public function inTheListItComesThroughNoOther(string $name): void
    {
        $shown = $this->shown($name);

        Expect::same([null, null], [$shown->viaOrganizationId, $shown->viaOrganizationName]);
    }

    private function listed(string $name): OpportunitySheet
    {
        return $this->shown($name)->opportunity;
    }

    private function shown(string $name): OpportunityInList
    {
        return Expect::present(array_find($this->consulted(), static fn (OpportunityInList $shown): bool => $shown->opportunity->name === $name), sprintf('"%s" is not listed', $name));
    }

    /**
     * @return list<OpportunityInList>
     */
    private function consulted(): array
    {
        return $this->opportunities ?? throw new \LogicException(sprintf('The opportunities were not read: %s', $this->application->refusal()?->getMessage()));
    }
}
