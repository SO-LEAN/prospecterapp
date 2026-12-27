<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\MoveExchange;

final readonly class MoveExchange
{
    /**
     * @param int|null $durationInMinutes the exchange keeps its own when null (ADR 0119)
     */
    public function __construct(
        public string $prospectorId,
        public string $id,
        public \DateTimeImmutable $plannedAt,
        public \DateTimeImmutable $executedAt,
        public ?int $durationInMinutes = null,
    ) {
    }
}
