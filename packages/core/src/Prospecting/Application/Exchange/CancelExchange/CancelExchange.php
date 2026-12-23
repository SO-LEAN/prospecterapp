<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\CancelExchange;

final readonly class CancelExchange
{
    /**
     * @param string|null $canceller a `Canceller` value
     */
    public function __construct(
        public string $prospectorId,
        public string $id,
        public ?string $canceller,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
