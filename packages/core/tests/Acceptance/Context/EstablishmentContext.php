<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Prospecting\Application\Organization\FindEstablishments\FindEstablishments;
use Prospecter\Core\Prospecting\Application\Organization\SearchEstablishments\FoundEstablishment;
use Prospecter\Core\Prospecting\Application\Organization\SearchEstablishments\SearchEstablishments;
use Prospecter\Core\Prospecting\Domain\Model\Establishment;
use Prospecter\Core\SharedKernel\Domain\Company\Siret;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Tests\Core\Acceptance\Expect;

final class EstablishmentContext implements Context
{
    use SharesTheScenario;

    /** @var list<FoundEstablishment>|null */
    private ?array $proposed = null;
    private bool $unanswered = false;

    #[Given('l\'annuaire des entreprises connaît les établissements :')]
    public function theDirectoryKnows(TableNode $table): void
    {
        foreach ($table->getHash() as $row) {
            $this->application->directory->know(new Establishment(new Siret($row['SIRET']), $row['dénomination'], new Address($row['rue'], $row['code postal'], $row['ville'], $row['pays'] ?? null), $row['activité'], 'fermé' === $row['état'], $row['commune']));
        }
    }

    #[Given('l\'annuaire des entreprises ne répond pas')]
    public function theDirectoryDoesNotAnswer(): void
    {
        $this->application->directory->stopAnswering();
    }

    #[When('je cherche le SIRET de :name')]
    public function iSearchTheSiretOf(string $name): void
    {
        try {
            $this->proposed = $this->application->searchEstablishments(new SearchEstablishments($this->scenario->idOf($name)));
        } catch (\RuntimeException) {
            $this->unanswered = true;
        }
    }

    #[When('je cherche :name dans l\'annuaire')]
    public function iSearchTheDirectoryFor(string $name): void
    {
        try {
            $this->proposed = $this->application->findEstablishments(new FindEstablishments($name));
        } catch (\RuntimeException) {
            $this->unanswered = true;
        }
    }

    #[Then('l\'annuaire me propose :')]
    public function theDirectoryProposes(TableNode $table): void
    {
        $proposed = Expect::present($this->proposed, sprintf('Establishments were expected, got: %s', $this->unanswered ? 'no answer' : $this->application->refusal()?->getMessage()));
        $expected = $table->getHash();
        $columns = array_flip(array_keys($expected[0] ?? []));
        Expect::same($expected, array_map(static fn (FoundEstablishment $establishment): array => array_intersect_key([
            'SIRET' => $establishment->siret,
            'dénomination' => $establishment->name,
            'adresse' => $establishment->address,
            'rue' => (string) $establishment->street,
            'code postal' => (string) $establishment->postalCode,
            'ville' => (string) $establishment->city,
            'pays' => (string) $establishment->country,
            'activité' => (string) $establishment->activity,
            'fermé' => $establishment->closed ? 'oui' : 'non',
        ], $columns), $proposed));
    }

    #[Then('l\'annuaire ne me propose rien')]
    public function theDirectoryProposesNothing(): void
    {
        Expect::same([], $this->proposed);
    }

    #[Then('l\'annuaire ne me propose rien, faute de réponse')]
    public function theDirectoryProposesNothingForWantOfAnAnswer(): void
    {
        Expect::that($this->unanswered, 'The directory was expected not to answer');
    }
}
