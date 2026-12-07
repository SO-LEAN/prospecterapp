<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory;

use Prospecter\Core\Prospecting\Application\Organization\SearchEstablishments\FoundEstablishment;
use Prospecter\Core\Prospecting\Application\OrganizationSheet;
use Prospecter\Core\Prospecting\Application\Port\OrganizationSheetRetriever;
use Prospecter\Core\Prospecting\Domain\Exception\NoEstablishmentToCompare;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownEstablishment;
use Prospecter\Core\Prospecting\Domain\Model\Difference;
use Prospecter\Core\Prospecting\Domain\Model\Establishment;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Port\EstablishmentDirectory;
use Prospecter\Core\Prospecting\Domain\Rule\LegalForms;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Company\Siret;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;

final readonly class CompareWithDirectoryHandler implements QueryHandler
{
    public function __construct(
        private OrganizationSheetRetriever $organizationSheetRetriever,
        private EstablishmentDirectory $directory,
    ) {
    }

    public function __invoke(CompareWithDirectory $query, CompareWithDirectoryOutput $output): void
    {
        $organization = $this->organizationSheetRetriever->get(new OrganizationId($query->organizationId));
        $establishment = $this->establishmentWith(self::siretToCompare($query, $organization));

        $output->present(new DirectoryComparison(FoundEstablishment::of($establishment), self::fieldsOf($organization, $establishment)));
    }

    /**
     * @throws NoEstablishmentToCompare
     */
    private static function siretToCompare(CompareWithDirectory $query, OrganizationSheet $organization): Siret
    {
        $siret = $query->siret ?? $organization->siret ?? throw NoEstablishmentToCompare::for($organization->fullName);

        return new Siret($siret);
    }

    /**
     * @throws UnknownEstablishment
     */
    private function establishmentWith(Siret $siret): Establishment
    {
        return $this->directory->withSiret($siret) ?? throw UnknownEstablishment::withSiret($siret);
    }

    /**
     * @return list<ComparedField>
     */
    private static function fieldsOf(OrganizationSheet $organization, Establishment $establishment): array
    {
        return array_values(array_filter([
            self::compared('corporateName', $organization->corporateName, $establishment->name),
            self::compared('legalForm', $organization->form, LegalForms::shortFormOf($establishment->legalCategory)),
            self::compared('siret', $organization->siret, $establishment->siret->value),
            self::compared('address', self::lineOf(new Address($organization->street, $organization->postalCode, $organization->city)), self::lineOf($establishment->address)),
        ]));
    }

    /**
     * Null when the directory gives nothing to take.
     */
    private static function compared(string $field, ?string $inProspecter, ?string $inDirectory): ?ComparedField
    {
        return null === $inDirectory ? null : new ComparedField($field, $inProspecter, $inDirectory, lcfirst(Difference::between($inProspecter, $inDirectory)->name));
    }

    /**
     * An address on one line, without its country. Null when it has no part.
     */
    private static function lineOf(Address $address): ?string
    {
        $line = (string) new Address($address->street, $address->postalCode, $address->city);

        return '' === $line ? null : $line;
    }
}
