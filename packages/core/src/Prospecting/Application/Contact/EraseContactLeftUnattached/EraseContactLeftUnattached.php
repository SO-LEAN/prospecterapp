<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\EraseContactLeftUnattached;

final readonly class EraseContactLeftUnattached
{
    public function __construct(
        public string $personId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
