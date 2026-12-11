<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

/**
 * An exchange as an organization's follow-up names it: when it happens, and through which channel.
 */
final readonly class Milestone
{
    public function __construct(public \DateTimeImmutable $at, public Channel $channel)
    {
    }
}
