<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewWorkInProgress;

final readonly class ViewWorkInProgress
{
    public function __construct(
        public string $accountId,
        public string $memberId,
        public \DateTimeImmutable $at,
    ) {
    }
}
