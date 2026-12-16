<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Prospecting\Contract\Event\OrganizationFactsChanged;
use Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunity\ConsultOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\EraseOpportunity\EraseOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\ForgetInterlocutorOfForgottenContact\ForgetInterlocutorOfForgottenContact;
use Prospecter\Core\Sales\Application\Opportunity\LoseOpportunity\LoseOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\LoseOpportunityOfUnprospectedOrganization\LoseOpportunityOfUnprospectedOrganization;
use Prospecter\Core\Sales\Application\Opportunity\MoveOpportunity\MoveOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\OpenOpportunity\OpenOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Opportunity\ReviseOpportunity\ReviseOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\StageInSheet;
use Prospecter\Core\Sales\Application\Opportunity\WinOpportunity\WinOpportunity;
use Prospecter\Core\Sales\Contract\Event\OpportunityFactsChanged;
use Prospecter\Core\Sales\Domain\Event\OpportunityLost;
use Prospecter\Core\Sales\Domain\Event\OpportunityMoved;
use Prospecter\Core\Sales\Domain\Event\OpportunityOpened;
use Prospecter\Core\Sales\Domain\Event\OpportunityWon;
use Prospecter\Core\Sales\Domain\Model\Deal;
use Prospecter\Core\Sales\Domain\Model\LossReason;
use Prospecter\Core\Sales\Domain\Model\Opportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Model\OpportunityStage;
use Prospecter\Core\Sales\Domain\Model\Outcome;
use Prospecter\Core\Sales\Domain\Model\StageEntry;
use Prospecter\Core\SharedKernel\Application\Exception\ErrorType;
use Prospecter\Core\SharedKernel\Application\Exception\UseCaseRefused;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Acceptance\Vocabulary;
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
    /** What a client sends for a closing, which is no stage. */
    private const array CLOSINGS = ['Gagnée' => 'won', 'Perdue' => 'lost'];
    private const array LOSS_REASONS = [
        'Prix' => LossReason::Price,
        'Calendrier' => LossReason::Timing,
        'Autre candidat choisi' => LossReason::AnotherCandidateChosen,
        'Projet abandonné' => LossReason::ProjectAbandoned,
        'Autre' => LossReason::Other,
    ];
    private const int CENTS = 100;

    /**
     * @var array<string, string> each opportunity's id, by its name
     */
    private array $opportunities = [];
    private ?string $last = null;
    private ?OpportunitySheet $consulted = null;

    /**
     * A stage is sent as the client sends it. A label the scenario does not know is sent as it is.
     */
    #[Given('j\'ai fait passer :name à l\'étape :stage')]
    #[When('je fais passer :name à l\'étape :stage')]
    #[When('je la fais passer à l\'étape :stage')]
    public function iMoveTheOpportunity(string $stage, ?string $name = null): void
    {
        $this->move($this->scenario->me()->id()->value, $name ?? $this->lastName(), $stage);
    }

    #[When('un prospecteur de :account fait passer :name à l\'étape :stage')]
    public function aProspectorOfMovesTheOpportunity(string $account, string $name, string $stage): void
    {
        $this->move($this->prospectorOf($account), $name, $stage);
    }

    private function move(string $memberId, string $name, string $stage): void
    {
        $this->application->dispatch(new MoveOpportunity(
            memberId: $memberId,
            opportunityId: $this->idOf($name),
            stage: isset(self::STAGES[$stage]) ? self::STAGES[$stage]->value : self::CLOSINGS[$stage] ?? $stage,
            executedAt: $this->application->now(),
        ));
    }

    #[Then('son changement d\'étape de :from à :to est publié')]
    public function itsMoveIsPublished(string $from, string $to): void
    {
        $moved = array_filter($this->application->events->published(OpportunityMoved::class), fn (OpportunityMoved $event): bool => $event->opportunity->value === $this->last);

        Expect::same([[self::STAGES[$from]->value, self::STAGES[$to]->value]], array_values(array_map(static fn (OpportunityMoved $event): array => [$event->from, $event->to], $moved)));
    }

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

    #[When('j\'ouvre l\'opportunité :name sans organisation')]
    public function iOpenTheOpportunityWithoutOrganization(string $name): void
    {
        $this->open($name, null);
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

        Expect::same([$this->scenario->idOf($organization), null], [$deal->organization->value, $deal->endClient]);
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
        $open = array_filter($this->application->opportunities->of($this->scenario->me()->accountId()), static fn (Opportunity $opportunity): bool => StateOf::the($opportunity)->object('deal', Deal::class)->organization->value === $organizationId);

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

    #[Given('j\'ai ouvert l\'opportunité :name avec :organization et le contact :contact')]
    #[When('j\'ouvre l\'opportunité :name avec :organization et le contact :contact')]
    public function iOpenTheOpportunityWithTheContact(string $name, string $organization, string $contact): void
    {
        $this->open($name, $organization, interlocutorId: $this->scenario->personIdOf($contact));
    }

    #[When('la fin de la prospection de :organization est publiée de nouveau')]
    public function theEndOfProspectingIsPublishedAgain(string $organization): void
    {
        $organizationId = $this->scenario->idOf($organization);
        $facts = array_filter($this->application->events->published(OrganizationFactsChanged::class), static fn (OrganizationFactsChanged $fact): bool => $fact->organizationId === $organizationId && !$fact->present);
        $this->application->publishAgain(Expect::present(array_last($facts), sprintf('The end of prospecting "%s" was not published', $organization)));
    }

    #[When('la perte de :name parvient après son effacement')]
    public function itsLossArrivesAfterItsErasure(string $name): void
    {
        $this->application->dispatch(new LoseOpportunityOfUnprospectedOrganization($this->scenario->me()->accountId()->value, $this->idOf($name), $this->application->now()));
    }

    #[When('l\'oubli de :contact parvient à :name')]
    public function theForgettingOfTheContactArrives(string $contact, string $name): void
    {
        $this->application->dispatch(new ForgetInterlocutorOfForgottenContact(
            accountId: $this->scenario->me()->accountId()->value,
            opportunityId: $this->idOf($name),
            contactId: $this->scenario->personIdOf($contact),
            executedAt: $this->application->now(),
        ));
    }

    #[Then('la fin de la prospection n\'échoue pour aucune opportunité')]
    public function theEndOfProspectingFailsForNoOpportunity(): void
    {
        Expect::same([], array_map(static fn (\Throwable $failure): string => $failure->getMessage(), $this->application->events->failuresOf(OrganizationFactsChanged::class)));
    }

    #[Then(':name n\'a plus d\'interlocuteur')]
    public function theOpportunityHasNoInterlocutor(string $name): void
    {
        Expect::same(null, $this->dealOf($name)->interlocutor);
    }

    #[Then('l\'interlocuteur de :name est :contact')]
    public function theInterlocutorIs(string $name, string $contact): void
    {
        Expect::same($this->scenario->personIdOf($contact), $this->dealOf($name)->interlocutor?->value);
    }

    #[Then('le refus nomme l\'interlocuteur :contact')]
    public function theRefusalNamesTheInterlocutor(string $contact): void
    {
        $this->expectRefusal(ErrorType::BusinessRuleViolated, 'notAContactOfTheOrganization', 'interlocutorId', ['interlocutor' => $this->scenario->personIdOf($contact)]);
    }

    #[Then('le refus porte sur le champ :field, pour la raison :reason')]
    public function theRefusalIsAboutTheField(string $field, string $reason): void
    {
        $this->expectRefusal(ErrorType::BusinessRuleViolated, $reason, $field, []);
    }

    #[Then('le refus nomme l\'étape :stage, pour la raison :reason')]
    public function theRefusalNamesTheStage(string $stage, string $reason): void
    {
        $this->expectRefusal(ErrorType::BusinessRuleViolated, $reason, 'stage', ['stage' => self::CLOSINGS[$stage] ?? $stage]);
    }

    #[Then('le refus dit que :name est close')]
    public function theRefusalSaysItIsClosed(string $name): void
    {
        $this->expectRefusal(ErrorType::NotPossibleInItsState, 'closedOpportunity', UseCaseRefused::WHOLE_REQUEST, ['opportunity' => $this->idOf($name)]);
    }

    #[Then('le refus nomme l\'échange avec :contact')]
    public function theRefusalNamesTheExchange(string $contact): void
    {
        $this->expectRefusal(ErrorType::BusinessRuleViolated, 'exchangeWithoutOrganization', 'exchangeId', ['exchange' => $this->exchangeWith($contact)]);
    }

    /**
     * @param array<string, string> $context
     */
    private function expectRefusal(ErrorType $type, string $reason, string $field, array $context): void
    {
        $refusal = $this->application->refusal();

        Expect::same([$type, $reason, $field, $context], [$refusal?->type, $refusal?->reason, $refusal?->field, $refusal?->context]);
    }

    #[Given('j\'ai ouvert l\'opportunité :name avec :organization, pour le client final :endClient')]
    #[When('j\'ouvre l\'opportunité :name avec :organization, pour le client final :endClient')]
    public function iOpenTheOpportunityForTheEndClient(string $name, string $organization, string $endClient): void
    {
        $this->open($name, $organization, endClientId: $this->scenario->idOf($endClient));
    }

    /**
     * Each organization as the opportunity keeps it: its identity only.
     */
    #[Then(':name est avec :organization, pour :endClient')]
    public function theOpportunityDealsWithFor(string $name, string $organization, string $endClient): void
    {
        $deal = $this->dealOf($name);

        Expect::same([$this->scenario->idOf($organization), $this->scenario->idOf($endClient)], [$deal->organization->value, $deal->endClient?->value]);
    }

    #[Given('j\'ai ouvert l\'opportunité :name avec :organization, un TJM de :rate €, un démarrage le :startsOn et une durée de :days jours')]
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
        $state = StateOf::the($this->opportunityNamed($name));

        Expect::same([self::STAGES[$stage], null], [$state->value('stage'), $state->objectOrNull('outcome', Outcome::class)]);
    }

    #[Given('j\'ai gagné :name')]
    #[When('je gagne :name')]
    public function iWinTheOpportunity(string $name): void
    {
        $this->application->dispatch(new WinOpportunity($this->scenario->me()->id()->value, $this->idOf($name), $this->application->now()));
    }

    #[When('je perds :name pour la raison :reason, avec le commentaire :comment')]
    public function iLoseTheOpportunity(string $name, string $reason, string $comment): void
    {
        $this->lose($name, isset(self::LOSS_REASONS[$reason]) ? self::LOSS_REASONS[$reason]->value : $reason, $comment);
    }

    #[Given('j\'ai perdu :name pour la raison :reason')]
    public function iLostTheOpportunity(string $name, string $reason): void
    {
        $this->lose($name, self::LOSS_REASONS[$reason]->value, null);
    }

    #[When('je perds :name sans dire pourquoi')]
    public function iLoseTheOpportunityWithoutReason(string $name): void
    {
        $this->lose($name, null, null);
    }

    #[Then(':name est gagnée, depuis l\'étape :stage')]
    public function theOpportunityIsWon(string $name, string $stage): void
    {
        $state = StateOf::the($this->opportunityNamed($name));
        $outcome = $state->object('outcome', Outcome::class);

        Expect::same([self::STAGES[$stage], true], [$state->value('stage'), $outcome->isWon()]);
    }

    #[Then(':name est perdue pour la raison :reason, avec le commentaire :comment')]
    public function theOpportunityIsLostWithAComment(string $name, string $reason, string $comment): void
    {
        $this->expectLost($name, $reason, $comment);
    }

    #[Then(':name est perdue pour la raison :reason, sans commentaire')]
    public function theOpportunityIsLostWithoutComment(string $name, string $reason): void
    {
        $this->expectLost($name, $reason, null);
    }

    #[Then('son gain depuis l\'étape :stage est publié')]
    public function itsWinIsPublished(string $stage): void
    {
        $won = array_filter($this->application->events->published(OpportunityWon::class), fn (OpportunityWon $event): bool => $event->opportunity->value === $this->last);

        Expect::same([self::STAGES[$stage]->value], array_values(array_map(static fn (OpportunityWon $event): string => $event->stage, $won)));
    }

    #[Then('sa perte pour la raison :reason est publiée')]
    public function itsLossIsPublished(string $reason): void
    {
        $lost = array_filter($this->application->events->published(OpportunityLost::class), fn (OpportunityLost $event): bool => $event->opportunity->value === $this->last);

        Expect::same([[$this->scenario->me()->id()->value, self::LOSS_REASONS[$reason]->value, $this->application->now()]], array_values(array_map(static fn (OpportunityLost $event): array => [$event->by?->value, $event->reason, $event->occurredAt], $lost)));
    }

    #[Then('la frise de :name montre :')]
    public function theTimelineShows(string $name, TableNode $table): void
    {
        $state = StateOf::the($this->opportunityNamed($name));
        $labels = array_flip(array_map(static fn (OpportunityStage $stage): string => $stage->value, self::STAGES));
        $shown = array_map(static fn (StageEntry $entry): array => ['étape' => $labels[$entry->stage->value], 'depuis' => Vocabulary::describeFrenchMoment($entry->enteredAt)], $state->listOf('stages', StageEntry::class));
        $outcome = $state->objectOrNull('outcome', Outcome::class);
        if (null !== $outcome) {
            $shown[] = ['étape' => $outcome->isWon() ? 'Gagnée' : 'Perdue', 'depuis' => Vocabulary::describeFrenchMoment($outcome->closedAt)];
        }

        Expect::same(array_map(static fn (array $row): array => ['étape' => $row['étape'], 'depuis' => Vocabulary::describeFrenchMoment(Vocabulary::frenchMoment($row['depuis']))], $table->getColumnsHash()), $shown);
    }

    #[Then('le fait publié de :name est présent, révision :revision, avec les étapes :')]
    public function itsPublishedFactsArePresentWithTheStages(string $name, int $revision, TableNode $table): void
    {
        $facts = $this->lastFactsOf($name);
        $labels = array_flip(array_map(static fn (OpportunityStage $stage): string => $stage->value, self::STAGES));
        $stages = array_map(static fn (string $stage, \DateTimeImmutable $enteredAt): array => ['étape' => $labels[$stage], 'depuis' => Vocabulary::describeFrenchMoment($enteredAt)], $facts->stages, $facts->stagesEnteredAt);

        Expect::same(
            [$this->scenario->me()->accountId()->value, true, $revision, array_map(static fn (array $row): array => ['étape' => $row['étape'], 'depuis' => Vocabulary::describeFrenchMoment(Vocabulary::frenchMoment($row['depuis']))], $table->getColumnsHash()), null],
            [$facts->accountId, $facts->present, $facts->revision, $stages, $facts->outcome],
        );
    }

    #[Then('le fait publié de :name la dit gagnée le :moment')]
    public function itsPublishedFactsSayItWon(string $name, string $moment): void
    {
        $facts = $this->lastFactsOf($name);

        Expect::same(['won', null, Vocabulary::describeFrenchMoment(Vocabulary::frenchMoment($moment))], [$facts->outcome, $facts->lossReason, null === $facts->closedAt ? null : Vocabulary::describeFrenchMoment($facts->closedAt)]);
    }

    #[Then('le fait publié de :name la dit perdue pour la raison :reason le :moment')]
    public function itsPublishedFactsSayItWasLost(string $name, string $reason, string $moment): void
    {
        $facts = $this->lastFactsOf($name);

        Expect::same(['lost', self::LOSS_REASONS[$reason]->value, Vocabulary::describeFrenchMoment(Vocabulary::frenchMoment($moment))], [$facts->outcome, $facts->lossReason, null === $facts->closedAt ? null : Vocabulary::describeFrenchMoment($facts->closedAt)]);
    }

    #[Then('le fait publié de :name se traite avec :organization')]
    public function itsPublishedFactsNameTheOrganization(string $name, string $organization): void
    {
        Expect::same($this->scenario->organizationNamed($organization)->id()->value, $this->lastFactsOf($name)->organizationId);
    }

    #[Then('le fait publié de :name a pour interlocuteur :contact')]
    public function itsPublishedFactsNameTheInterlocutor(string $name, string $contact): void
    {
        Expect::same($this->scenario->personIdOf($contact), $this->lastFactsOf($name)->interlocutorId);
    }

    #[Then('le fait publié de :name est absent, révision :revision')]
    public function itsPublishedFactsAreAbsent(string $name, int $revision): void
    {
        $facts = $this->lastFactsOf($name);

        Expect::same([false, $revision, [], []], [$facts->present, $facts->revision, $facts->stages, $facts->stagesEnteredAt]);
    }

    /**
     * The worker delivers in no order: the fact of a win may come again after the erasure's.
     */
    #[When('le gain de :name est publié de nouveau')]
    public function itsWinIsPublishedAgain(string $name): void
    {
        $id = $this->idOf($name);
        $won = array_filter($this->application->events->published(OpportunityFactsChanged::class), static fn (OpportunityFactsChanged $facts): bool => $facts->opportunityId === $id && 'won' === $facts->outcome);
        $this->application->publishAgain(Expect::present(array_last($won), sprintf('No win of "%s" was published', $name)));
    }

    /**
     * The worker delivers in no order: the fact of an opening may come again after the loss's.
     */
    #[When('l\'ouverture de :name est publiée de nouveau')]
    public function itsOpeningIsPublishedAgain(string $name): void
    {
        $id = $this->idOf($name);
        $open = array_filter($this->application->events->published(OpportunityFactsChanged::class), static fn (OpportunityFactsChanged $facts): bool => $facts->opportunityId === $id && $facts->present && null === $facts->outcome);
        $this->application->publishAgain(Expect::present(array_first($open), sprintf('No opening of "%s" was published', $name)));
    }

    private function lastFactsOf(string $name): OpportunityFactsChanged
    {
        $id = $this->idOf($name);
        $published = array_filter($this->application->events->published(OpportunityFactsChanged::class), static fn (OpportunityFactsChanged $facts): bool => $facts->opportunityId === $id);

        return Expect::present(array_last($published), sprintf('No facts of "%s" were published', $name));
    }

    private function lose(string $name, ?string $reason, ?string $comment): void
    {
        $this->application->dispatch(new LoseOpportunity($this->scenario->me()->id()->value, $this->idOf($name), $reason, $comment, $this->application->now()));
    }

    private function expectLost(string $name, string $reason, ?string $comment): void
    {
        $outcome = StateOf::the($this->opportunityNamed($name))->object('outcome', Outcome::class);

        Expect::same([false, self::LOSS_REASONS[$reason], $comment], [$outcome->isWon(), $outcome->lossReason, $outcome->comment]);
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
        return Expect::present($this->application->opportunities->find($this->scenario->me()->accountId(), new OpportunityId($this->idOf($name))), sprintf('"%s" is not stored', $name));
    }

    private function idOf(string $name): string
    {
        return $this->opportunities[$name] ?? throw new \LogicException(sprintf('No opportunity "%s" in the scenario', $name));
    }

    #[When('je corrige l\'opportunité :name avec un TJM de :rate €, un démarrage le :startsOn et une durée de :days jours')]
    public function iReviseItsEngagement(string $name, int $rate, string $startsOn, int $days): void
    {
        $this->revise($name, dailyRate: $rate * self::CENTS, startsOn: self::day($startsOn), days: $days);
    }

    #[When('je renomme l\'opportunité :name en :newName')]
    public function iRenameTheOpportunity(string $name, string $newName): void
    {
        $this->revise($name, newName: $newName);
    }

    #[When('je donne à l\'opportunité :name l\'interlocuteur :contact')]
    public function iGiveItAnInterlocutor(string $name, string $contact): void
    {
        $this->revise($name, interlocutorId: $this->scenario->personIdOf($contact));
    }

    #[When('je donne à l\'opportunité :name le client final :endClient')]
    public function iGiveItAnEndClient(string $name, string $endClient): void
    {
        $this->revise($name, endClientId: $this->scenario->idOf($endClient));
    }

    #[Given('j\'ai révisé les notes de l\'opportunité :name en :notes')]
    #[When('je révise les notes de l\'opportunité :name en :notes')]
    public function iReviseItsNotes(string $name, string $notes): void
    {
        $this->revise($name, notes: $notes);
    }

    #[Then('l\'opportunité :name a pour notes :notes')]
    public function theOpportunityHasTheNotes(string $name, string $notes): void
    {
        $this->iConsultTheOpportunity($name);

        Expect::same($notes, $this->consultedSheet()->notes);
    }

    #[Then('l\'opportunité :name n\'a pas de notes')]
    public function theOpportunityHasNoNotes(string $name): void
    {
        $this->iConsultTheOpportunity($name);

        Expect::same(null, $this->consultedSheet()->notes);
    }

    #[Then('l\'opportunité :name s\'appelle :newName')]
    public function theOpportunityIsNamed(string $name, string $newName): void
    {
        Expect::same($newName, $this->dealOf($name)->name->value);
    }

    #[When('j\'efface l\'opportunité :name')]
    public function iEraseTheOpportunity(string $name): void
    {
        $this->erase($this->scenario->me()->id()->value, $name);
    }

    #[When('un prospecteur de :account efface l\'opportunité :name')]
    public function aProspectorOfErasesTheOpportunity(string $account, string $name): void
    {
        $this->erase($this->prospectorOf($account), $name);
    }

    private function erase(string $memberId, string $name): void
    {
        $this->application->dispatch(new EraseOpportunity($memberId, $this->idOf($name), $this->application->now()));
    }

    private function prospectorOf(string $account): string
    {
        return $this->scenario->aMemberOf('le prospecteur de '.$account, $account, Role::User, Role::Prospector)->id()->value;
    }

    /**
     * Sends the opportunity as it is, but for what the scenario corrects.
     */
    private function revise(string $name, ?string $newName = null, ?string $interlocutorId = null, ?string $endClientId = null, ?int $dailyRate = null, ?\DateTimeImmutable $startsOn = null, ?int $days = null, ?string $notes = null): void
    {
        $deal = $this->dealOf($name);
        $this->application->dispatch(new ReviseOpportunity(
            memberId: $this->scenario->me()->id()->value,
            opportunityId: $this->idOf($name),
            name: $newName ?? $deal->name->value,
            endClientId: $endClientId ?? $deal->endClient?->value,
            interlocutorId: $interlocutorId ?? $deal->interlocutor?->value,
            dailyRate: $dailyRate ?? $deal->engagement->dailyRate,
            startsOn: $startsOn ?? $deal->engagement->startsOn,
            days: $days ?? $deal->engagement->days,
            notes: $notes ?? StateOf::the($this->opportunityNamed($name))->stringOrNull('notes'),
            executedAt: $this->application->now(),
        ));
    }

    #[When('je consulte l\'opportunité :name')]
    public function iConsultTheOpportunity(string $name): void
    {
        $this->consulted = $this->application->consultOpportunity(new ConsultOpportunity($this->scenario->me()->id()->value, $this->idOf($name)));
    }

    #[When('un prospecteur de :account consulte l\'opportunité :name')]
    public function aProspectorOfConsultsTheOpportunity(string $account, string $name): void
    {
        $this->consulted = $this->application->consultOpportunity(new ConsultOpportunity($this->prospectorOf($account), $this->idOf($name)));
    }

    #[Then('je lis l\'opportunité :')]
    public function iReadTheOpportunity(TableNode $table): void
    {
        $expected = Vocabulary::rows($table);
        if (isset($expected['interlocuteur'])) {
            $expected['interlocuteur'] = $this->scenario->personIdOf($expected['interlocuteur']);
        }
        if (isset($expected['close le'])) {
            $expected['close le'] = Vocabulary::describeFrenchMoment(Vocabulary::frenchMoment($expected['close le']));
        }

        Expect::same($expected, array_intersect_key($this->described($this->consultedSheet()), $expected));
    }

    #[Then('sa fiche montre la frise :')]
    public function itsSheetShowsTheTimeline(TableNode $table): void
    {
        $labels = array_flip(array_map(static fn (OpportunityStage $stage): string => $stage->value, self::STAGES));
        $shown = array_map(static fn (StageInSheet $entry): array => ['étape' => $labels[$entry->stage], 'depuis' => Vocabulary::describeFrenchMoment($entry->enteredAt)], $this->consultedSheet()->stages);

        Expect::same(array_map(static fn (array $row): array => ['étape' => $row['étape'], 'depuis' => Vocabulary::describeFrenchMoment(Vocabulary::frenchMoment($row['depuis']))], $table->getColumnsHash()), $shown);
    }

    #[Then('elle permet :intents')]
    public function itAllows(string $intents): void
    {
        Expect::same(explode(', ', $intents), $this->consultedSheet()->possibleIntents);
    }

    #[Then('elle vient de l\'échange avec :contact')]
    public function itComesFromTheExchange(string $contact): void
    {
        Expect::same($this->exchangeWith($contact), $this->consultedSheet()->openedFromExchangeId);
    }

    private function consultedSheet(): OpportunitySheet
    {
        return $this->consulted ?? throw new \LogicException(sprintf('The opportunity was not read: %s', $this->application->refusal()?->getMessage()));
    }

    /**
     * @return array<string, string|null> what the member reads, under the scenarios' labels
     */
    private function described(OpportunitySheet $sheet): array
    {
        $stages = array_flip(array_map(static fn (OpportunityStage $stage): string => $stage->value, self::STAGES));
        $reasons = array_flip(array_map(static fn (LossReason $reason): string => $reason->value, self::LOSS_REASONS));

        return [
            'nom' => $sheet->name,
            'organisation' => $this->scenario->organizationNameOf($sheet->organizationId),
            'client final' => $this->scenario->organizationNameOf($sheet->endClientId),
            'interlocuteur' => $sheet->interlocutorId,
            'étape' => $stages[$sheet->stage],
            'TJM' => null === $sheet->dailyRate ? null : intdiv($sheet->dailyRate, self::CENTS).' €',
            'démarrage' => $sheet->startsOn?->format('d/m/Y'),
            'durée' => null === $sheet->days ? null : $sheet->days.' jours',
            'montant estimé' => null === $sheet->estimatedAmount ? null : intdiv($sheet->estimatedAmount, self::CENTS).' €',
            'issue' => match ($sheet->outcome) {
                'won' => 'gagnée',
                'lost' => 'perdue',
                default => 'ouverte',
            },
            'raison' => null === $sheet->lossReason ? null : $reasons[$sheet->lossReason],
            'commentaire' => $sheet->lossComment,
            'close le' => null === $sheet->closedAt ? null : Vocabulary::describeFrenchMoment($sheet->closedAt),
        ];
    }
}
