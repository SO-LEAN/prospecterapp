<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

enum Channel: string
{
    case Call = 'call';
    case Sms = 'sms';
    case Email = 'email';
    case LinkedIn = 'linkedIn';
    case Malt = 'malt';
    case Meeting = 'meeting';
    case VideoCall = 'videoCall';
    case Other = 'other';

    public function mayBePlanned(): bool
    {
        return in_array($this, [self::Call, self::Meeting, self::VideoCall], true);
    }

    public function isSpoken(): bool
    {
        return in_array($this, [self::Call, self::Meeting, self::VideoCall], true);
    }

    public function isHeldSomewhere(): bool
    {
        return self::Meeting === $this;
    }

    public function isJoinedByALink(): bool
    {
        return self::VideoCall === $this;
    }

    public function hasAVenue(): bool
    {
        return $this->isHeldSomewhere() || $this->isJoinedByALink();
    }
}
