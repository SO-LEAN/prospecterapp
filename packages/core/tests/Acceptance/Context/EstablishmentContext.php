<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory\ComparedField;
use Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory\CompareWithDirectory;
use Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory\DirectoryComparison;
use Prospecter\Core\Prospecting\Application\Organization\FindEstablishments\FindEstablishments;
use Prospecter\Core\Prospecting\Application\Organization\SearchEstablishments\FoundEstablishment;
use Prospecter\Core\Prospecting\Application\Organization\SearchEstablishments\SearchEstablishments;
use Prospecter\Core\Prospecting\Domain\Model\Establishment;
use Prospecter\Core\SharedKernel\Application\Exception\ErrorType;
use Prospecter\Core\SharedKernel\Domain\Company\Siret;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Tests\Core\Acceptance\Expect;

final class EstablishmentContext implements Context
{
    use SharesTheScenario;

    private const array FIELDS = ['corporateName' => 'raison sociale', 'legalForm' => 'forme juridique', 'siret' => 'SIRET', 'address' => 'adresse'];
    private const array DIFFERENCES = ['none' => 'aucune', 'caseOnly' => 'à la casse près', 'toAdd' => 'à ajouter', 'toReplace' => 'à remplacer'];

    /** @var list<FoundEstablishment>|null */
    private ?array $proposed = null;
    private bool $unanswered = false;
    private ?DirectoryComparison $comparison = null;

    #[Given('l\'annuaire des entreprises connaît les établissements :')]
    public function theDirectoryKnows(TableNode $table): void
    {
        foreach ($table->getHash() as $row) {
            $this->application->directory->know(new Establishment(new Siret($row['SIRET']), $row['dénomination'], new Address($row['rue'], $row['code postal'], $row['ville'], $row['pays'] ?? null), $row['activité'] ?? null, 'fermé' === $row['état'], $row['commune'] ?? null, $row['nature juridique'] ?? null));
        }
    }

    #[Given('l\'annuaire des entreprises ne répond pas')]
    public function theDirectoryDoesNotAnswer(): void
    {
        $this->application->directory->stopAnswering();
    }

    #[Given('l\'annuaire des entreprises ne répond qu\'à la recherche dans une commune')]
    public function theDirectoryAnswersOnlyInAMunicipality(): void
    {
        $this->application->directory->answerOnlyInAMunicipality();
    }

    #[Given('l\'annuaire des entreprises ne répond qu\'à la recherche partout')]
    public function theDirectoryAnswersOnlyEverywhere(): void
    {
        $this->application->directory->answerOnlyEverywhere();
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

    #[When('je compare :name à l\'annuaire')]
    public function iCompareWithTheDirectory(string $name): void
    {
        $this->compare(new CompareWithDirectory($this->scenario->idOf($name)));
    }

    #[When('je compare :name à l\'établissement :siret de l\'annuaire')]
    public function iCompareWithTheEstablishment(string $name, string $siret): void
    {
        $this->compare(new CompareWithDirectory($this->scenario->idOf($name), $siret));
    }

    private function compare(CompareWithDirectory $query): void
    {
        try {
            $this->comparison = $this->application->compareWithDirectory($query);
        } catch (\RuntimeException) {
            $this->unanswered = true;
        }
    }

    #[Then('l\'annuaire propose :')]
    public function theDirectoryOffers(TableNode $table): void
    {
        Expect::same($table->getHash(), array_map(static fn (ComparedField $field): array => [
            'champ' => self::FIELDS[$field->field],
            'dans Prospecter' => (string) $field->inProspecter,
            'dans l\'annuaire' => $field->inDirectory,
            'différence' => self::DIFFERENCES[$field->difference],
        ], $this->compared()->fields));
    }

    #[Then('l\'annuaire propose d\'ajouter le SIRET :siret')]
    public function theDirectoryOffersToAddTheSiret(string $siret): void
    {
        Expect::same([null, $siret, 'toAdd'], $this->comparedSiret());
    }

    #[Then('l\'annuaire propose de remplacer le SIRET :recorded par :siret')]
    public function theDirectoryOffersToReplaceTheSiret(string $recorded, string $siret): void
    {
        Expect::same([$recorded, $siret, 'toReplace'], $this->comparedSiret());
    }

    #[Then('l\'annuaire propose d\'ajouter la forme juridique :form')]
    public function theDirectoryOffersToAddTheLegalForm(string $form): void
    {
        Expect::same([null, $form, 'toAdd'], $this->comparedField('legalForm'));
    }

    /**
     * @return array{?string, ?string, ?string} what Prospecter records, what the directory gives, and their difference
     */
    private function comparedSiret(): array
    {
        return $this->comparedField('siret');
    }

    /**
     * @return array{?string, ?string, ?string} what Prospecter records, what the directory gives, and their difference
     */
    private function comparedField(string $name): array
    {
        $field = array_find($this->compared()->fields, static fn (ComparedField $field): bool => $name === $field->field);

        return [$field?->inProspecter, $field?->inDirectory, $field?->difference];
    }

    #[Then('l\'annuaire signale que l\'établissement est fermé')]
    public function theDirectoryTellsTheEstablishmentHasClosed(): void
    {
        Expect::that($this->compared()->establishment->closed, 'The establishment was expected to be closed');
    }

    #[Then('c\'est refusé : l\'annuaire ne connaît pas le SIRET :siret')]
    public function itIsRefusedForAnUnknownSiret(string $siret): void
    {
        $refusal = $this->application->refusal();
        Expect::that(ErrorType::NotFound === $refusal?->type, sprintf('Not found was expected, got: %s', $refusal?->getMessage() ?? 'no refusal'));
        Expect::same('unknownEstablishment', $refusal?->reason);
        Expect::same(sprintf('The directory knows no establishment with SIRET %s', $siret), $refusal?->getMessage());
    }

    #[Then('le refus porte sur le SIRET de :name')]
    public function theRefusalConcernsTheSiretOf(string $name): void
    {
        $refusal = $this->application->refusal();
        Expect::same(['siret', ['organization' => $name]], [$refusal?->field, $refusal?->context]);
    }

    #[Then('c\'est refusé, faute de réponse de l\'annuaire')]
    public function itIsRefusedForWantOfAnAnswer(): void
    {
        Expect::that($this->unanswered, 'The directory was expected not to answer');
    }

    private function compared(): DirectoryComparison
    {
        return Expect::present($this->comparison, sprintf('A comparison was expected, got: %s', $this->unanswered ? 'no answer' : $this->application->refusal()?->getMessage()));
    }
}
