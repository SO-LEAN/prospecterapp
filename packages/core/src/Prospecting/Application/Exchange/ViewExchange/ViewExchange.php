<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ViewExchange;

final readonly class ViewExchange
{
    /**
     * @param \DateTimeImmutable|null $movedFrom the moment it was moved from, when read just after a move (ADR 0135)
     */
    public function __construct(
        public string $prospectorId,
        public string $id,
        public \DateTimeImmutable $asOf,
        public ?\DateTimeImmutable $movedFrom = null,
    ) {
    }
}
