<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

/** From `since`, included, to `before`, excluded. */
final readonly class ConversationPeriod
{
    public function __construct(
        public ?\DateTimeImmutable $since,
        public ?\DateTimeImmutable $before,
    ) {
    }
}
