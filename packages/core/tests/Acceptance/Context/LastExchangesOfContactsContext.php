<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Prospecting\Application\Contact\ConsultLastExchangesOfContacts\ConsultLastExchangesOfContacts;
use Prospecter\Core\Prospecting\Application\Contact\ConsultLastExchangesOfContacts\LastExchangeWithContact;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Acceptance\Vocabulary;

/**
 * The last exchange held with several contacts at once, as a list of contacts shows it.
 */
final class LastExchangesOfContactsContext implements Context
{
    use SharesTheScenario;

    /** @var array<string, string> the contacts asked about, their names by their ids */
    private array $asked = [];

    /** @var array<string, LastExchangeWithContact|null>|null */
    private ?array $lastExchanges = null;

    #[Given('l\'historique des contacts est en retard sur leurs échanges')]
    public function theTimelinesLagBehind(): void
    {
        $this->application->followUpSources->lagBehind();
    }

    #[When('le suivi des contacts est recalculé')]
    public function theFollowUpsAreRebuilt(): void
    {
        $this->application->rebuildFollowUps();
    }

    #[When('je consulte le dernier échange de mes contacts :')]
    public function iConsultTheLastExchangeOfMyContacts(TableNode $contacts): void
    {
        $this->asked = array_combine(array_map($this->scenario->personIdOf(...), $contacts->getColumn(0)), $contacts->getColumn(0));
        $this->lastExchanges = $this->application->consultLastExchangesOfContacts(new ConsultLastExchangesOfContacts($this->application->signedIn(), array_keys($this->asked)));
    }

    #[Then('je vois le dernier échange de mes contacts :')]
    public function iSeeTheLastExchangeOfMyContacts(TableNode $expected): void
    {
        $lastExchanges = Expect::present($this->lastExchanges, sprintf('The last exchanges were expected, got: %s', $this->application->refusal()?->getMessage()));
        $seen = array_map(fn (string $id, ?LastExchangeWithContact $lastExchange): array => [
            'contact' => $this->asked[$id] ?? $id,
            'dernier échange' => null === $lastExchange ? '' : sprintf('%s du %s', Vocabulary::describeChannel($lastExchange->channel), Vocabulary::describeFrenchMoment($lastExchange->at)),
        ], array_keys($lastExchanges), $lastExchanges);

        Expect::same($expected->getColumnsHash(), $seen);
    }
}
