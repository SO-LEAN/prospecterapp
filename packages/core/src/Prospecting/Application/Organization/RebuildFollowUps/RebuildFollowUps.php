<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\RebuildFollowUps;

final readonly class RebuildFollowUps
{
    public function __construct(public \DateTimeImmutable $executedAt)
    {
    }
}
