<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Domain\Model\Establishment;
use Prospecter\Core\Prospecting\Domain\Port\EstablishmentDirectory;
use Prospecter\Core\SharedKernel\Domain\Company\Siret;

/**
 * The public company directory as the scenarios see it. It holds the establishments they declare, in the order
 * they declare them. It finds an establishment when its name contains the name searched, whatever the case, and
 * by its SIRET. It stops answering for a while when a scenario says so: to every search, or only to the search in a
 * municipality or only to the search everywhere.
 */
final class KnownEstablishmentsDirectory implements EstablishmentDirectory
{
    /** @var list<Establishment> */
    private array $establishments = [];
    private bool $answering = true;
    private bool $answeringEverywhere = true;
    private bool $answeringInAMunicipality = true;

    public function know(Establishment $establishment): void
    {
        $this->establishments[] = $establishment;
    }

    public function stopAnswering(): void
    {
        $this->answering = false;
    }

    public function answerOnlyInAMunicipality(): void
    {
        $this->answeringEverywhere = false;
    }

    public function answerOnlyEverywhere(): void
    {
        $this->answeringInAMunicipality = false;
    }

    public function named(string $name): array
    {
        if (!$this->answeringEverywhere) {
            throw new \RuntimeException('The directory does not answer a search everywhere');
        }

        return $this->namedAnywhere($name);
    }

    public function namedIn(string $name, string $municipalityCode): array
    {
        if (!$this->answeringInAMunicipality) {
            throw new \RuntimeException('The directory does not answer a search in a municipality');
        }

        return array_values(array_filter($this->namedAnywhere($name), static fn (Establishment $establishment): bool => $establishment->municipalityCode === $municipalityCode));
    }

    public function withSiret(Siret $siret): ?Establishment
    {
        $this->ensureAnswering();

        return array_find($this->establishments, static fn (Establishment $establishment): bool => $establishment->siret->value === $siret->value);
    }

    /**
     * @return list<Establishment>
     */
    private function namedAnywhere(string $name): array
    {
        $this->ensureAnswering();

        return array_values(array_filter($this->establishments, static fn (Establishment $establishment): bool => str_contains(mb_strtolower($establishment->name), mb_strtolower($name))));
    }

    private function ensureAnswering(): void
    {
        if (!$this->answering) {
            throw new \RuntimeException('The directory does not answer');
        }
    }
}
