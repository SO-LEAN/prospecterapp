<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Sales\Application\Opportunity\OpenOpportunity\OpenOpportunity;
use Prospecter\Core\Sales\Domain\Event\OpportunityOpened;
use Prospecter\Core\Sales\Domain\Model\Deal;
use Prospecter\Core\Sales\Domain\Model\DealParty;
use Prospecter\Core\Sales\Domain\Model\Opportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Model\OpportunityStage;
use Prospecter\Core\SharedKernel\Application\Exception\ErrorType;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Double\StateOf;

/**
 * The business opportunities of Sales (ADR 0263): opened, moved from stage to stage, closed, revised and erased.
 */
final class OpportunityContext implements Context
{
    use SharesTheScenario;

    private const array STAGES = [
        'Découverte' => OpportunityStage::Discovery,
        'Qualification' => OpportunityStage::Qualification,
        'Proposition' => OpportunityStage::Proposal,
        'Entretiens client' => OpportunityStage::ClientInterviews,
        'Négociation' => OpportunityStage::Negotiation,
    ];
    private const int CENTS = 100;

    /**
     * @var array<string, string> each opportunity's id, by its name
     */
    private array $opportunities = [];
    private ?string $last = null;

    #[Given('j\'ai ouvert l\'opportunité :name avec :organization')]
    #[When('j\'ouvre l\'opportunité :name avec :organization')]
    public function iOpenTheOpportunity(string $name, string $organization): void
    {
        $this->open($name, $organization);
    }

    #[When('j\'ouvre l\'opportunité :name depuis l\'échange avec :contact')]
    public function iOpenTheOpportunityFromTheExchange(string $name, string $contact): void
    {
        $this->open($name, null, exchangeId: $this->exchangeWith($contact));
    }

    #[When('j\'ouvre l\'opportunité :name depuis un échange inconnu')]
    public function iOpenTheOpportunityFromAnUnknownExchange(string $name): void
    {
        $this->open($name, null, exchangeId: $this->application->newIdentity());
    }

    #[Then(':name est avec :organization')]
    public function theOpportunityDealsWith(string $name, string $organization): void
    {
        $deal = $this->dealOf($name);

        Expect::same([$this->scenario->idOf($organization), $organization, null], [$deal->organization->id->value, $deal->organization->name, $deal->endClient]);
    }

    #[Then(':name reste liée à l\'échange avec :contact')]
    public function theOpportunityKeepsItsExchange(string $name, string $contact): void
    {
        Expect::same($this->exchangeWith($contact), $this->dealOf($name)->openedFrom?->value);
    }

    #[Then(':organization a :count opportunités ouvertes')]
    public function theOrganizationHasOpenOpportunities(string $organization, int $count): void
    {
        $organizationId = $this->scenario->idOf($organization);
        $open = array_filter($this->application->opportunities->of($this->scenario->me()->accountId()), static fn (Opportunity $opportunity): bool => StateOf::the($opportunity)->object('deal', Deal::class)->organization->id->value === $organizationId);

        Expect::same($count, count($open));
    }

    /**
     * The only exchange noted or planned with the contact.
     */
    private function exchangeWith(string $contact): string
    {
        $exchanges = $this->application->exchanges->withContact($this->scenario->contactIdOf($contact), $this->scenario->me()->accountId());

        return 1 === count($exchanges) ? $exchanges[0]->id()->value : throw new \LogicException(sprintf('One exchange with "%s" was expected, %d found', $contact, count($exchanges)));
    }

    #[When('j\'ouvre l\'opportunité :name avec :organization et le contact :contact')]
    public function iOpenTheOpportunityWithTheContact(string $name, string $organization, string $contact): void
    {
        $this->open($name, $organization, interlocutorId: $this->scenario->personIdOf($contact));
    }

    #[Then('l\'interlocuteur de :name est :contact')]
    public function theInterlocutorIs(string $name, string $contact): void
    {
        Expect::same($this->scenario->personIdOf($contact), $this->dealOf($name)->interlocutor?->value);
    }

    #[Then('le refus nomme l\'interlocuteur :contact')]
    public function theRefusalNamesTheInterlocutor(string $contact): void
    {
        $refusal = $this->application->refusal();

        Expect::same([ErrorType::BusinessRuleViolated, 'notAContactOfTheOrganization', 'interlocutorId', ['interlocutor' => $this->scenario->personIdOf($contact)]], [$refusal?->type, $refusal?->reason, $refusal?->field, $refusal?->context]);
    }

    #[When('j\'ouvre l\'opportunité :name avec :organization, pour le client final :endClient')]
    public function iOpenTheOpportunityForTheEndClient(string $name, string $organization, string $endClient): void
    {
        $this->open($name, $organization, endClientId: $this->scenario->idOf($endClient));
    }

    /**
     * Each organization as the opportunity keeps it: its identity and the name Prospecting gave it.
     */
    #[Then(':name est avec :organization, pour :endClient')]
    public function theOpportunityDealsWithFor(string $name, string $organization, string $endClient): void
    {
        $deal = $this->dealOf($name);
        $kept = static fn (?DealParty $party): ?array => null === $party ? null : [$party->id->value, $party->name];

        Expect::same(
            [[$this->scenario->idOf($organization), $organization], [$this->scenario->idOf($endClient), $endClient]],
            [$kept($deal->organization), $kept($deal->endClient)],
        );
    }

    #[When('j\'ouvre l\'opportunité :name avec :organization, un TJM de :rate €, un démarrage le :startsOn et une durée de :days jours')]
    public function iOpenTheOpportunityWithItsEngagement(string $name, string $organization, int $rate, string $startsOn, int $days): void
    {
        $this->open($name, $organization, dailyRate: $rate * self::CENTS, startsOn: self::day($startsOn), days: $days);
    }

    #[Then(':name a un TJM de :rate €, démarre le :startsOn pour :days jours')]
    public function theOpportunityHasItsEngagement(string $name, int $rate, string $startsOn, int $days): void
    {
        $engagement = $this->dealOf($name)->engagement;

        Expect::same([$rate * self::CENTS, self::day($startsOn)->format('Y-m-d'), $days], [$engagement->dailyRate, $engagement->startsOn?->format('Y-m-d'), $engagement->days]);
    }

    #[Then('/^son montant estimé est de (?<amount>[\d ]+) €$/')]
    public function itsEstimatedAmountIs(string $amount): void
    {
        $engagement = $this->dealOf($this->lastName())->engagement;

        Expect::same((int) str_replace(' ', '', $amount) * self::CENTS, $engagement->estimatedAmount());
    }

    private static function day(string $day): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromFormat('!d/m/Y', $day) ?: throw new \LogicException(sprintf('"%s" is not a day', $day));
    }

    private function lastName(): string
    {
        return array_search($this->last, $this->opportunities, true) ?: throw new \LogicException('No opportunity opened yet');
    }

    private function dealOf(string $name): Deal
    {
        return StateOf::the($this->opportunityNamed($name))->object('deal', Deal::class);
    }

    private function open(string $name, ?string $organization, ?string $interlocutorId = null, ?string $endClientId = null, ?int $dailyRate = null, ?\DateTimeImmutable $startsOn = null, ?int $days = null, ?string $exchangeId = null): void
    {
        $id = $this->application->newIdentity();
        $this->opportunities[$name] = $this->last = $id;
        $this->application->dispatch(new OpenOpportunity(
            memberId: $this->scenario->me()->id()->value,
            opportunityId: $id,
            name: $name,
            organizationId: null === $organization ? null : $this->scenario->idOf($organization),
            exchangeId: $exchangeId,
            endClientId: $endClientId,
            interlocutorId: $interlocutorId,
            dailyRate: $dailyRate,
            startsOn: $startsOn,
            days: $days,
            executedAt: $this->application->now(),
        ));
    }

    #[Then(':name est ouverte, à l\'étape :stage')]
    public function theOpportunityIsOpenAtTheStage(string $name, string $stage): void
    {
        Expect::same(self::STAGES[$stage], StateOf::the($this->opportunityNamed($name))->value('stage'));
    }

    #[Then('son ouverture est publiée')]
    public function itsOpeningIsPublished(): void
    {
        $opened = array_filter($this->application->events->published(OpportunityOpened::class), fn (OpportunityOpened $event): bool => $event->opportunity->value === $this->last);

        Expect::same([[$this->scenario->me()->id()->value, $this->application->now()]], array_values(array_map(static fn (OpportunityOpened $event): array => [$event->by->value, $event->occurredAt], $opened)));
    }

    #[Then(':name n\'existe pas')]
    public function theOpportunityDoesNotExist(string $name): void
    {
        Expect::same(null, $this->application->opportunities->find($this->scenario->me()->accountId(), new OpportunityId($this->opportunities[$name])));
    }

    private function opportunityNamed(string $name): Opportunity
    {
        $id = $this->opportunities[$name] ?? throw new \LogicException(sprintf('No opportunity "%s" in the scenario', $name));

        return Expect::present($this->application->opportunities->find($this->scenario->me()->accountId(), new OpportunityId($id)), sprintf('"%s" is not stored', $name));
    }
}
