<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Prospecting\Application\FollowUpSheet;
use Prospecter\Core\Prospecting\Application\Organization\AccountFollowUps;
use Prospecter\Core\Prospecting\Application\Organization\ViewWhoToFollowUp\ViewWhoToFollowUp;
use Tests\Core\Acceptance\Expect;

/**
 * The organizations of the signed-in prospector's account that they should follow up, read at the query's moment and
 * threshold, as the API reads them.
 */
final class WhoToFollowUpContext implements Context
{
    use SharesTheScenario;

    private ?ViewWhoToFollowUp $query = null;

    private ?AccountFollowUps $followUps = null;

    private ?FollowUpSheet $organization = null;

    #[When('je consulte qui relancer')]
    public function iViewWhoToFollowUp(): void
    {
        $this->view(new ViewWhoToFollowUp($this->application->signedIn(), $this->application->readingNow()));
    }

    #[When('je consulte qui relancer après :days jours de silence')]
    public function iViewWhoToFollowUpAfter(int $days): void
    {
        $this->view(new ViewWhoToFollowUp($this->application->signedIn(), $this->application->readingNow(), $days));
    }

    private function view(ViewWhoToFollowUp $query): void
    {
        $this->query = $query;
        $this->followUps = $this->application->viewWhoToFollowUp($query);
    }

    #[Then('/^"(?<name>[^"]+)" est à relancer, silencieuse depuis (?<days>\d+) jours$/')]
    public function isQuiet(string $name, int $days): void
    {
        $this->organization = $this->toFollowUp($name);

        Expect::same(['quiet', $days], [$this->reasonOf($this->organization), $this->organization->quietDaysAsOf($this->query()->at)]);
    }

    #[Then('/^son dernier échange est un appel du (?<day>\S+) à (?<time>\S+)$/')]
    public function itsLastExchangeIsACall(string $day, string $time): void
    {
        $organization = Expect::present($this->organization, 'No organization to follow up was read');

        Expect::same(['call', sprintf('%s à %s', $day, $time)], [$organization->lastExchangeChannel, $organization->lastExchangeAt?->setTimezone($this->application->readerClock())->format('d/m/Y à G\hi')]);
    }

    #[Then('/^"(?<name>[^"]+)" est à relancer : appel manqué du (?<day>\S+) à (?<time>\S+)$/')]
    public function hasAMissedCall(string $name, string $day, string $time): void
    {
        $organization = $this->toFollowUp($name);

        Expect::same(['missedCall', sprintf('%s à %s', $day, $time)], [$this->reasonOf($organization), $organization->missedCallAt?->setTimezone($this->application->readerClock())->format('d/m/Y à G\hi')]);
    }

    #[Then('je relance dans cet ordre :')]
    public function iFollowUpInThisOrder(TableNode $organizations): void
    {
        Expect::same($organizations->getColumn(0), array_map($this->answer()->nameOf(...), $this->organizationsToFollowUp()));
    }

    #[Then(':name n\'est pas à relancer')]
    public function isNotToFollowUp(string $name): void
    {
        Expect::same([], array_values(array_filter($this->organizationsToFollowUp(), fn (FollowUpSheet $organization): bool => $this->answer()->nameOf($organization) === $name)));
    }

    private function toFollowUp(string $name): FollowUpSheet
    {
        return Expect::present(array_find($this->organizationsToFollowUp(), fn (FollowUpSheet $organization): bool => $this->answer()->nameOf($organization) === $name), sprintf('"%s" is not to follow up', $name));
    }

    private function reasonOf(FollowUpSheet $organization): string
    {
        return $this->answer()->reasonToFollowUp($organization, $this->query()->at, $this->query()->quietForDays);
    }

    /**
     * @return list<FollowUpSheet>
     */
    private function organizationsToFollowUp(): array
    {
        return $this->answer()->toFollowUpAt($this->query()->at, $this->query()->quietForDays);
    }

    private function query(): ViewWhoToFollowUp
    {
        return Expect::present($this->query, 'Who to follow up was not asked');
    }

    private function answer(): AccountFollowUps
    {
        return Expect::present($this->followUps, sprintf('Who to follow up was expected, got: %s', $this->application->refusal()?->getMessage()));
    }
}
