<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

/**
 * The moments a last conversation falls between to give a temperature: from `since`, included, to `before`, excluded.
 * None of them leaves that side open.
 */
final readonly class ConversationPeriod
{
    public function __construct(
        public ?\DateTimeImmutable $since,
        public ?\DateTimeImmutable $before,
    ) {
    }
}
