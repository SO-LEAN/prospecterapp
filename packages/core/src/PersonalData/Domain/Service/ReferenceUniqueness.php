<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Service;

use Prospecter\Core\PersonalData\Domain\Exception\ReferenceAlreadyUsed;
use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\PersonalData\Domain\Repository\PersonRepository;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReference;

final readonly class ReferenceUniqueness
{
    public function __construct(private PersonRepository $persons)
    {
    }

    /**
     * A reference the person held before stays theirs, even when another contact logged it before links were unique
     * (ADR 0165).
     *
     * @param list<ExternalReference> $heldBefore
     *
     * @throws ReferenceAlreadyUsed
     */
    public function ensureAvailableFor(Person $person, array $heldBefore = []): void
    {
        if (Purpose::Prospecting !== $person->purpose()) {
            return;
        }

        foreach ($person->references()->all() as $reference) {
            if (!array_any($heldBefore, static fn (ExternalReference $held): bool => $held->key() === $reference->key())) {
                $this->ensureHeldByNoOther($person, $reference);
            }
        }
    }

    /**
     * @throws ReferenceAlreadyUsed
     */
    private function ensureHeldByNoOther(Person $person, ExternalReference $reference): void
    {
        $holder = $this->persons->contactHoldingReference($person->accountId(), $reference, except: $person->id());

        if (null !== $holder) {
            throw ReferenceAlreadyUsed::heldBy($holder);
        }
    }
}
