<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewColleaguesToTransferTo;

final readonly class ViewColleaguesToTransferTo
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
