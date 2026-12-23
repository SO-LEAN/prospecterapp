<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\GetContactsTemperatures;

final readonly class GetContactsTemperatures
{
    /**
     * @param \DateTimeImmutable $asOf      on the reader's clock
     * @param list<string>       $personIds
     */
    public function __construct(
        public string $prospectorId,
        public \DateTimeImmutable $asOf,
        public array $personIds,
    ) {
    }
}
