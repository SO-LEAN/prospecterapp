<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunityHistory\ConsultOpportunityHistory;
use Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunityHistory\OpportunityHistory;
use Prospecter\Core\Sales\Application\Opportunity\LoseOpportunity\LoseOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\OpenOpportunity\OpenOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Opportunity\StageInSheet;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Acceptance\Vocabulary;

/**
 * The member's closed opportunities, the last closed first.
 */
final class OpportunityHistoryContext implements Context
{
    use SharesTheScenario;

    private const array STAGES = [
        'discovery' => 'Découverte',
        'qualification' => 'Qualification',
        'proposal' => 'Proposition',
        'clientInterviews' => 'Entretiens client',
        'negotiation' => 'Négociation',
    ];
    private const array OUTCOMES = ['won' => 'gagnée', 'lost' => 'perdue'];
    private const array LOSS_REASONS = [
        'price' => 'Prix',
        'timing' => 'Calendrier',
        'anotherCandidateChosen' => 'Autre candidat choisi',
        'projectAbandoned' => 'Projet abandonné',
        'other' => 'Autre',
    ];
    private const int CENTS = 100;

    private ?OpportunityHistory $history = null;

    /**
     * Opened and lost one minute apart, the last one first in the history.
     */
    #[Given(':count opportunités avec :organization perdues pour la raison :reason')]
    public function lostOpportunities(int $count, string $organization, string $reason): void
    {
        $member = $this->scenario->me()->id()->value;

        for ($rank = 1; $rank <= $count; ++$rank) {
            $this->application->itIs($this->application->now()->modify('+1 minute'));
            $id = $this->application->newIdentity();
            $this->application->dispatch(new OpenOpportunity(memberId: $member, opportunityId: $id, name: 'Opportunité '.$rank, organizationId: $this->scenario->idOf($organization), exchangeId: null, endClientId: null, interlocutorId: null, dailyRate: null, startsOn: null, days: null, executedAt: $this->application->now()));
            $this->application->dispatch(new LoseOpportunity($member, $id, (string) array_search($reason, self::LOSS_REASONS, true), null, $this->application->now()));
        }
    }

    /**
     * Opened and lost at one moment, one minute after the last one, each with an identity after the previous one.
     */
    #[Given(':count opportunités avec :organization perdues au même instant pour la raison :reason')]
    public function lostAtTheSameMoment(int $count, string $organization, string $reason): void
    {
        $member = $this->scenario->me()->id()->value;
        $this->application->itIs($this->application->now()->modify('+1 minute'));

        for ($rank = 1; $rank <= $count; ++$rank) {
            $id = $this->application->newIdentity();
            $this->application->dispatch(new OpenOpportunity(memberId: $member, opportunityId: $id, name: 'Opportunité '.$rank, organizationId: $this->scenario->idOf($organization), exchangeId: null, endClientId: null, interlocutorId: null, dailyRate: null, startsOn: null, days: null, executedAt: $this->application->now()));
            $this->application->dispatch(new LoseOpportunity($member, $id, (string) array_search($reason, self::LOSS_REASONS, true), null, $this->application->now()));
        }
    }

    #[When('je consulte l\'historique des opportunités')]
    public function iConsultTheHistory(): void
    {
        $this->history = $this->application->consultOpportunityHistory(new ConsultOpportunityHistory($this->scenario->me()->id()->value));
    }

    #[When('je consulte la suite de l\'historique')]
    public function iConsultTheRestOfTheHistory(): void
    {
        $this->iConsultTheHistory();
        $this->history = $this->application->consultOpportunityHistory(new ConsultOpportunityHistory($this->scenario->me()->id()->value, after: $this->consulted()->next));
    }

    #[Then('l\'historique en montre :count et donne un lien vers la suite')]
    public function theHistoryShowsAndLinksTheRest(int $count): void
    {
        $history = $this->consulted();

        Expect::same([$count, array_last($history->opportunities)?->id], [count($history->opportunities), $history->next]);
    }

    #[Then('l\'historique n\'a pas de suite')]
    public function theHistoryHasNoRest(): void
    {
        Expect::same(null, $this->consulted()->next);
    }

    #[When('/^je consulte l\'historique des opportunités (?<outcome>gagnées|perdues)$/')]
    public function iConsultTheHistoryOf(string $outcome): void
    {
        $this->history = $this->application->consultOpportunityHistory(new ConsultOpportunityHistory($this->scenario->me()->id()->value, outcome: 'gagnées' === $outcome ? 'won' : 'lost'));
    }

    /**
     * Both days on the reader's clock.
     */
    #[When('/^je consulte l\'historique des opportunités closes du (?<from>\S+) au (?<to>\S+)$/')]
    public function iConsultTheHistoryOfThePeriod(string $from, string $to): void
    {
        $this->history = $this->application->consultOpportunityHistory(new ConsultOpportunityHistory(
            memberId: $this->scenario->me()->id()->value,
            closedFrom: $this->dayOnTheReadersClock($from),
            closedTo: $this->dayOnTheReadersClock($to),
        ));
    }

    #[When('un prospecteur de :account consulte l\'historique des opportunités')]
    public function aProspectorOfConsultsTheHistory(string $account): void
    {
        $prospector = $this->scenario->aMemberOf('le prospecteur de '.$account, $account, Role::User, Role::Prospector)->id()->value;
        $this->history = $this->application->consultOpportunityHistory(new ConsultOpportunityHistory($prospector));
    }

    #[Then('l\'historique est vide')]
    public function theHistoryIsEmpty(): void
    {
        Expect::same([], $this->consulted()->opportunities);
    }

    #[Then('je vois dans l\'historique :names')]
    public function iSeeInTheHistory(string $names): void
    {
        Expect::same(explode(', ', $names), array_map(static fn (OpportunitySheet $opportunity): string => $opportunity->name, $this->consulted()->opportunities));
    }

    /**
     * Each stage it entered, then how it was closed.
     */
    #[Then('dans l\'historique, la frise de :name montre :')]
    public function inTheHistoryTheTimelineShows(string $name, TableNode $table): void
    {
        $opportunity = $this->shown($name);
        $shown = array_map(static fn (StageInSheet $entry): array => ['étape' => self::STAGES[$entry->stage], 'depuis' => Vocabulary::describeFrenchMoment($entry->enteredAt)], $opportunity->stages);
        $shown[] = ['étape' => 'won' === $opportunity->outcome ? 'Gagnée' : 'Perdue', 'depuis' => Vocabulary::describeFrenchMoment(Expect::present($opportunity->closedAt, 'A closed opportunity has its closing moment'))];

        Expect::same(array_map(static fn (array $row): array => ['étape' => $row['étape'], 'depuis' => Vocabulary::describeFrenchMoment(Vocabulary::frenchMoment($row['depuis']))], $table->getColumnsHash()), $shown);
    }

    #[Then('dans l\'historique, :name vient de l\'échange avec :contact')]
    public function inTheHistoryItComesFromTheExchange(string $name, string $contact): void
    {
        $exchanges = $this->application->exchanges->withContact($this->scenario->contactIdOf($contact), $this->scenario->me()->accountId());

        Expect::same(array_map(static fn (Exchange $exchange): string => $exchange->id()->value, $exchanges), [$this->shown($name)->openedFromExchangeId]);
    }

    #[Then('l\'historique montre :')]
    public function theHistoryShows(TableNode $table): void
    {
        $expected = array_map(fn (array $row): array => isset($row['interlocuteur']) && '' !== $row['interlocuteur'] ? array_replace($row, ['interlocuteur' => $this->scenario->personIdOf($row['interlocuteur'])]) : $row, $table->getColumnsHash());
        $shown = array_map(fn (OpportunitySheet $opportunity): array => [
            'nom' => $opportunity->name,
            'organisation' => (string) $this->scenario->organizationNameOf($opportunity->organizationId),
            'interlocuteur' => (string) $opportunity->interlocutorId,
            'TJM' => null === $opportunity->dailyRate ? '' : intdiv($opportunity->dailyRate, self::CENTS).' €',
            'issue' => self::OUTCOMES[(string) $opportunity->outcome] ?? 'ouverte',
            'raison' => self::LOSS_REASONS[(string) $opportunity->lossReason] ?? '',
            'close le' => null === $opportunity->closedAt ? '' : Vocabulary::describeFrenchMoment($opportunity->closedAt),
        ], $this->consulted()->opportunities);

        Expect::same(
            array_map(static fn (array $row): array => array_replace($row, isset($row['close le']) && '' !== $row['close le'] ? ['close le' => Vocabulary::describeFrenchMoment(Vocabulary::frenchMoment($row['close le']))] : []), $expected),
            array_map(static fn (array $row): array => array_intersect_key($row, $expected[0] ?? []), $shown),
        );
    }

    private function shown(string $name): OpportunitySheet
    {
        return Expect::present(array_find($this->consulted()->opportunities, static fn (OpportunitySheet $shown): bool => $shown->name === $name), sprintf('"%s" is not in the history', $name));
    }

    private function dayOnTheReadersClock(string $day): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromFormat('!d/m/Y', $day, $this->application->readerClock()) ?: throw new \LogicException(sprintf('"%s" is no day', $day));
    }

    private function consulted(): OpportunityHistory
    {
        return $this->history ?? throw new \LogicException(sprintf('The history was not read: %s', $this->application->refusal()?->getMessage()));
    }
}
