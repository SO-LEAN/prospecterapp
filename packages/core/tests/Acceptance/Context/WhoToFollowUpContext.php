<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Prospecting\Application\Organization\ViewWhoToFollowUp\OrganizationToFollowUp;
use Prospecter\Core\Prospecting\Application\Organization\ViewWhoToFollowUp\ViewWhoToFollowUp;
use Prospecter\Core\Prospecting\Application\Organization\ViewWhoToFollowUp\WhoToFollowUp;
use Tests\Core\Acceptance\Expect;

/**
 * The organizations of the signed-in prospector's account that they should follow up.
 */
final class WhoToFollowUpContext implements Context
{
    use SharesTheScenario;

    private ?WhoToFollowUp $toFollowUp = null;

    private ?OrganizationToFollowUp $organization = null;

    #[When('je consulte qui relancer')]
    public function iViewWhoToFollowUp(): void
    {
        $this->toFollowUp = $this->application->viewWhoToFollowUp(new ViewWhoToFollowUp($this->application->signedIn(), $this->application->readingNow()));
    }

    #[Then('/^"(?<name>[^"]+)" est à relancer, silencieuse depuis (?<days>\d+) jours$/')]
    public function isQuiet(string $name, int $days): void
    {
        $this->organization = $this->toFollowUp($name);

        Expect::same(['quiet', $days], [$this->organization->reason, $this->organization->quietDays]);
    }

    #[Then('/^son dernier échange est un appel du (?<day>\S+) à (?<time>\S+)$/')]
    public function itsLastExchangeIsACall(string $day, string $time): void
    {
        $organization = Expect::present($this->organization, 'No organization to follow up was read');

        Expect::same(['call', sprintf('%s à %s', $day, $time)], [$organization->lastExchangeChannel, $organization->lastExchangeAt?->setTimezone($this->application->readerClock())->format('d/m/Y à G\hi')]);
    }

    #[When('je consulte qui relancer après :days jours de silence')]
    public function iViewWhoToFollowUpAfter(int $days): void
    {
        $this->toFollowUp = $this->application->viewWhoToFollowUp(new ViewWhoToFollowUp($this->application->signedIn(), $this->application->readingNow(), $days));
    }

    #[Then('le seuil est de :days jours')]
    public function theThresholdIs(int $days): void
    {
        Expect::same($days, $this->answer()->quietForDays);
    }

    #[Then('/^"(?<name>[^"]+)" est à relancer : appel manqué du (?<day>\S+) à (?<time>\S+)$/')]
    public function hasAMissedCall(string $name, string $day, string $time): void
    {
        $organization = $this->toFollowUp($name);

        Expect::same(['missedCall', sprintf('%s à %s', $day, $time)], [$organization->reason, $organization->missedCallAt?->setTimezone($this->application->readerClock())->format('d/m/Y à G\hi')]);
    }

    #[Then('je relance dans cet ordre :')]
    public function iFollowUpInThisOrder(TableNode $organizations): void
    {
        Expect::same($organizations->getColumn(0), array_map(static fn (OrganizationToFollowUp $organization): string => $organization->name, $this->answer()->organizations));
    }

    #[Then(':name n\'est pas à relancer')]
    public function isNotToFollowUp(string $name): void
    {
        Expect::same([], array_values(array_filter($this->answer()->organizations, static fn (OrganizationToFollowUp $organization): bool => $organization->name === $name)));
    }

    private function toFollowUp(string $name): OrganizationToFollowUp
    {
        return Expect::present(array_find($this->answer()->organizations, static fn (OrganizationToFollowUp $organization): bool => $organization->name === $name), sprintf('"%s" is not to follow up', $name));
    }

    private function answer(): WhoToFollowUp
    {
        return Expect::present($this->toFollowUp, sprintf('Who to follow up was expected, got: %s', $this->application->refusal()?->getMessage()));
    }
}
