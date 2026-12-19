<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ConsultColleaguesToTransferTo;

/**
 * Asks to which of these members the prospector may transfer a contact to attach they hold (ADR 0146). The members
 * are the prospector's team, as Accounts lists it.
 */
final readonly class ConsultColleaguesToTransferTo
{
    /**
     * @param list<string> $memberIds
     */
    public function __construct(
        public string $prospectorId,
        public string $personId,
        public array $memberIds,
    ) {
    }
}
