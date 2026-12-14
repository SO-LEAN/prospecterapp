<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

/**
 * How the prospector and the contact exchanged.
 */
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

    /**
     * Only a call, a meeting or a video call is agreed on beforehand. A message is just sent.
     */
    public function mayBePlanned(): bool
    {
        return in_array($this, [self::Call, self::Meeting, self::VideoCall], true);
    }

    /**
     * A call, a meeting or a video call: the contact answers there and then, unlike a message.
     */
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

    /**
     * A meeting has its place, and a video call has its link.
     */
    public function hasAVenue(): bool
    {
        return $this->isHeldSomewhere() || $this->isJoinedByALink();
    }
}
