<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Prospecting\Application\Exchange\CancelExchange\CancelExchange;
use Prospecter\Core\Prospecting\Application\Exchange\MarkExchangeDone\MarkExchangeDone;
use Prospecter\Core\Prospecting\Application\Exchange\MarkExchangeMissed\MarkExchangeMissed;
use Prospecter\Core\Prospecting\Application\Exchange\MoveExchange\MoveExchange;
use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\ViewExchange;
use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Application\Timeline\ViewUpcomingExchanges\ViewUpcomingExchanges;
use Prospecter\Core\Prospecting\Domain\Model\Canceller;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Acceptance\Vocabulary;
use Tests\Core\Double\State;
use Tests\Core\Double\StateOf;

/**
 * What a prospector does with a planned exchange: mark it done or missed, move it, or cancel it. In the scenarios,
 * "cette visio" or "cet appel" is the last exchange planned.
 */
final class PlannedExchangeContext implements Context
{
    use SharesTheScenario;

    private ?\DateTimeImmutable $movedFrom = null;

    #[Given('/^(?:(?<done>j\'ai marqué|je marque) cette visio|je la marque) faite$/')]
    public function iMarkItDone(string $done = ''): void
    {
        $this->markDone($this->planned()->object('facts', ExchangeFacts::class)->occurredAt, null);
        $this->expectAcceptedWhen($done, 'j\'ai marqué');
    }

    #[When('je marque cette visio faite avec le texte :report')]
    public function iMarkItDoneWithItsReport(string $report): void
    {
        $this->markDone($this->planned()->object('facts', ExchangeFacts::class)->occurredAt, $report);
    }

    #[When('/^je marque cette visio faite le (?<day>\S+) à (?<time>\S+)$/')]
    public function iMarkItDoneAt(string $day, string $time): void
    {
        $this->markDone(Vocabulary::frenchMoment(sprintf('%s à %s', $day, $time)), null);
    }

    #[Given('/^(?<done>j\'ai marqué|je marque) (?:cette visio manquée|cet appel manqué)$/')]
    public function iMarkItMissed(string $done): void
    {
        $this->application->dispatch(new MarkExchangeMissed($this->application->signedIn(), $this->scenario->theExchange(), $this->application->now()));
        $this->expectAcceptedWhen($done, 'j\'ai marqué');
    }

    #[Given('/^(?<done>j\'ai annulé|j\'annule) cette visio$/')]
    public function iCancelIt(string $done): void
    {
        $this->cancel(null);
        $this->expectAcceptedWhen($done, 'j\'ai annulé');
    }

    #[When('j\'annule cette visio à la demande du contact')]
    public function iCancelItForTheContact(): void
    {
        $this->cancel(Canceller::Contact);
    }

    #[When('/^je (?:déplace cette visio|la déplace) au (?<day>\S+) à (?<time>\S+)(?: pour (?<duration>.+))?$/')]
    public function iMoveIt(string $day, string $time, string $duration = ''): void
    {
        $minutes = '' === $duration ? null : Vocabulary::minutes($duration);
        $this->movedFrom = $this->planned()->object('facts', ExchangeFacts::class)->occurredAt;
        $this->application->dispatch(new MoveExchange($this->application->signedIn(), $this->scenario->theExchange(), Vocabulary::frenchMoment(sprintf('%s à %s', $day, $time)), $this->application->now(), $minutes));
    }

    #[Then('/^je (?<may>peux|ne peux pas) remettre cette visio à son ancien moment$/')]
    public function iMayMoveItBack(string $may): void
    {
        $detail = $this->application->viewExchange(new ViewExchange($this->application->signedIn(), $this->scenario->theExchange(), $this->application->now(), $this->movedFrom));
        $detail = Expect::present($detail, sprintf('The exchange was expected, got: %s', $this->application->refusal()?->getMessage()));

        Expect::same('peux' === $may, in_array('MoveExchangeBack', $detail->possibleIntentsFor($this->application->signedIn(), $this->application->now(), $this->movedFrom), true));
    }

    #[Then('elle n\'est plus dans ses échanges à venir')]
    public function itIsNoLongerUpcoming(): void
    {
        Expect::that(null === $this->application->refusal(), sprintf('Refused: %s', $this->application->refusal()?->getMessage()));
        $contact = $this->planned()->objectOrNull('contact', ContactId::class);
        $upcoming = $this->application->viewUpcomingExchanges(new ViewUpcomingExchanges($this->application->signedIn(), (string) $contact?->value, $this->application->now()));

        Expect::that(!array_any($upcoming->exchanges ?? [], fn (ExchangeInTimeline $exchange): bool => $exchange->id === $this->scenario->theExchange()), 'The exchange is still among the upcoming ones');
    }

    /**
     * The exchange's state as it is stored.
     */
    private function planned(): State
    {
        return StateOf::the(Expect::present($this->application->database->exchange($this->scenario->theExchange()), 'An exchange was expected to be planned'));
    }

    private function markDone(\DateTimeImmutable $occurredAt, ?string $report): void
    {
        $this->application->dispatch(new MarkExchangeDone($this->application->signedIn(), $this->scenario->theExchange(), $occurredAt, $report, $this->application->now()));
    }

    private function cancel(?Canceller $canceller): void
    {
        $this->application->dispatch(new CancelExchange($this->application->signedIn(), $this->scenario->theExchange(), $canceller?->value, $this->application->now()));
    }

    /**
     * A step that tells what was done before arranges the scenario. When the step is refused, the scenario is wrong.
     */
    private function expectAcceptedWhen(string $step, string $arranging): void
    {
        if ($arranging === $step) {
            Expect::that(null === $this->application->refusal(), sprintf('Refused: %s', $this->application->refusal()?->getMessage()));
        }
    }
}
