<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold;

final readonly class WhichContactsOthersHold
{
    /**
     * @param list<string> $personIds
     */
    public function __construct(
        public string $memberId,
        public array $personIds,
    ) {
    }
}
