<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Prospecting\Contract\Event\ExchangeFactsChanged;
use Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunity\ConsultOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\LinkExchangeToOpportunity\LinkExchangeToOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\UnlinkErasedExchange\UnlinkErasedExchange;
use Prospecter\Core\Sales\Application\Opportunity\UnlinkExchangeFromOpportunity\UnlinkExchangeFromOpportunity;
use Prospecter\Core\Sales\Domain\Event\ExchangeLinked;
use Prospecter\Core\Sales\Domain\Event\ExchangeUnlinked;
use Prospecter\Core\Sales\Domain\Model\Deal;
use Prospecter\Core\Sales\Domain\Model\Opportunity;
use Prospecter\Core\SharedKernel\Application\Exception\ErrorType;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Double\StateOf;

/**
 * The exchanges an opportunity's timeline shows: linked by a member, or by nobody when the opportunity is the only open
 * one of the exchange's organizations, and unlinked.
 */
final class OpportunityExchangesContext implements Context
{
    use SharesTheScenario;

    /**
     * @var array<string, int> each opportunity's revision before an event is delivered again, by its id
     */
    private array $revisions = [];

    /**
     * @var array<string, string> each opportunity's id by its name, kept once the opportunity is erased
     */
    private array $ids = [];

    #[Given('j\'ai lié l\'échange avec :contact à :name')]
    #[When('je lie l\'échange avec :contact à :name')]
    public function iLinkTheExchange(string $contact, string $name): void
    {
        $this->link($this->exchangeWith($contact), $name);
    }

    #[When('je lie un échange inconnu à :name')]
    public function iLinkAnUnknownExchange(string $name): void
    {
        $this->link($this->application->newIdentity(), $name);
    }

    private function link(string $exchange, string $name): void
    {
        $this->application->dispatch(new LinkExchangeToOpportunity(
            memberId: $this->scenario->me()->id()->value,
            opportunityId: $this->idOf($name),
            exchangeId: $exchange,
            executedAt: $this->application->now(),
        ));
    }

    #[When('je délie l\'échange avec :contact de :name')]
    public function iUnlinkTheExchange(string $contact, string $name): void
    {
        $this->application->dispatch(new UnlinkExchangeFromOpportunity(
            memberId: $this->scenario->me()->id()->value,
            opportunityId: $this->idOf($name),
            exchangeId: $this->exchangeWith($contact),
            executedAt: $this->application->now(),
        ));
    }

    #[Then('le retrait de l\'échange avec :contact de :name est publié, par moi')]
    public function theUnlinkIsPublishedByMe(string $contact, string $name): void
    {
        Expect::same([[$this->idOf($name), $this->exchangeWith($contact), $this->scenario->me()->id()->value]], array_map(
            static fn (ExchangeUnlinked $event): array => [$event->opportunity->value, $event->exchange->value, $event->by?->value],
            $this->application->events->published(ExchangeUnlinked::class),
        ));
    }

    /**
     * As when the bus delivers the exchange's first facts twice.
     */
    #[When('la création de l\'échange avec :contact est publiée de nouveau')]
    public function theCreationIsPublishedAgain(string $contact): void
    {
        $this->publishTheCreationAgain($this->exchangeWith($contact));
    }

    #[When('la création de cet échange est publiée de nouveau')]
    public function theCreationOfThisExchangeIsPublishedAgain(): void
    {
        $this->publishTheCreationAgain($this->scenario->theExchange());
    }

    #[Then('aucune réaction aux faits de cet échange n\'a échoué')]
    public function noReactionToItsFactsFailed(): void
    {
        Expect::same([], array_map(static fn (\Throwable $failure): string => $failure->getMessage(), $this->application->events->failuresOf(ExchangeFactsChanged::class)));
    }

    private function publishTheCreationAgain(string $exchange): void
    {
        $creation = array_find($this->application->events->published(ExchangeFactsChanged::class), static fn (ExchangeFactsChanged $facts): bool => $facts->exchangeId === $exchange && $facts->present);
        $this->publishAgain(Expect::present($creation, sprintf('The exchange %s was not published', $exchange)));
    }

    /**
     * As when the reaction to the exchange's erasure reaches the opportunity after the member unlinked the exchange,
     * or erased the opportunity.
     */
    #[When('/^l\'effacement de cet échange atteint "([^"]+)" après (?:le retrait|son effacement)$/')]
    public function theErasureReachesTheOpportunityLate(string $name): void
    {
        $this->rememberTheRevisions();
        $this->application->dispatch(new UnlinkErasedExchange($this->scenario->me()->accountId()->value, $this->idOf($name), $this->scenario->theExchange(), $this->application->now()));
    }

    private function publishAgain(ExchangeFactsChanged $facts): void
    {
        $this->rememberTheRevisions();
        $this->application->publishAgain($facts);
    }

    private function rememberTheRevisions(): void
    {
        foreach ($this->application->opportunities->of($this->scenario->me()->accountId()) as $opportunity) {
            $this->revisions[$opportunity->id()->value] = $this->application->database->revisionOf($opportunity->id()->value);
        }
    }

    #[Then('la révision de :name n\'a pas changé')]
    public function itsRevisionDidNotChange(string $name): void
    {
        $id = $this->idOf($name);

        Expect::same($this->revisions[$id] ?? null, $this->application->database->revisionOf($id));
    }

    #[Then('le retrait de cet échange de :name et :other est publié, par personne')]
    public function theUnlinksOfTheExchangeArePublishedByNobody(string $name, string $other): void
    {
        $exchange = $this->scenario->theExchange();

        Expect::same([[$this->idOf($name), $exchange, null], [$this->idOf($other), $exchange, null]], array_map(
            static fn (ExchangeUnlinked $event): array => [$event->opportunity->value, $event->exchange->value, $event->by?->value],
            $this->application->events->published(ExchangeUnlinked::class),
        ));
    }

    #[Then('la frise de :name montre l\'échange avec :contact')]
    public function theTimelineShowsTheExchange(string $name, string $contact): void
    {
        Expect::same([$this->exchangeWith($contact)], $this->exchangesInTheTimelineOf($name));
    }

    #[Then('la frise de :name ne montre aucun échange')]
    public function theTimelineShowsNoExchange(string $name): void
    {
        Expect::same([], $this->exchangesInTheTimelineOf($name));
    }

    #[Then('/^le lien de l\'échange avec "(?<contact>[^"]+)" à "(?<name>[^"]+)" est publié, par (?<by>moi|personne)$/')]
    public function theLinkIsPublished(string $contact, string $name, string $by): void
    {
        Expect::same([[$this->idOf($name), $this->exchangeWith($contact), 'moi' === $by ? $this->scenario->me()->id()->value : null]], array_map(
            static fn (ExchangeLinked $event): array => [$event->opportunity->value, $event->exchange->value, $event->by?->value],
            $this->application->events->published(ExchangeLinked::class),
        ));
    }

    #[Then('le refus nomme l\'échange avec :contact, d\'une autre organisation')]
    public function theRefusalNamesTheExchangeOfAnotherOrganization(string $contact): void
    {
        $refusal = $this->application->refusal();

        Expect::same(
            [ErrorType::BusinessRuleViolated, 'exchangeOfAnotherOrganization', 'exchangeId', ['exchange' => $this->exchangeWith($contact)]],
            [$refusal?->type, $refusal?->reason, $refusal?->field, $refusal?->context],
        );
    }

    /**
     * @return list<string>
     */
    private function exchangesInTheTimelineOf(string $name): array
    {
        $sheet = $this->application->consultOpportunity(new ConsultOpportunity($this->scenario->me()->id()->value, $this->idOf($name)));

        return Expect::present($sheet, sprintf('"%s" was not read', $name))->exchangeIds;
    }

    /**
     * The only exchange logged or planned with the contact.
     */
    private function exchangeWith(string $contact): string
    {
        $exchanges = $this->application->exchanges->withContact($this->scenario->contactIdOf($contact), $this->scenario->me()->accountId());

        return 1 === count($exchanges) ? $exchanges[0]->id()->value : throw new \LogicException(sprintf('One exchange with "%s" was expected, %d found', $contact, count($exchanges)));
    }

    private function idOf(string $name): string
    {
        return $this->ids[$name] ??= $this->idOfTheOpportunityNamed($name);
    }

    private function idOfTheOpportunityNamed(string $name): string
    {
        $named = array_find($this->application->opportunities->of($this->scenario->me()->accountId()), static fn (Opportunity $opportunity): bool => StateOf::the($opportunity)->object('deal', Deal::class)->name->value === $name);

        return Expect::present($named, sprintf('No opportunity "%s" in the scenario', $name))->id()->value;
    }
}
