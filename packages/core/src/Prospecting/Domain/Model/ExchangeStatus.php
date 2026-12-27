<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

enum ExchangeStatus: string
{
    case Planned = 'planned';
    case Done = 'done';
    case Missed = 'missed';
    case Cancelled = 'cancelled';

    public static function outcome(bool $missed): self
    {
        return $missed ? self::Missed : self::Done;
    }

    public function wasHeld(): bool
    {
        return self::Done === $this || self::Missed === $this;
    }
}
