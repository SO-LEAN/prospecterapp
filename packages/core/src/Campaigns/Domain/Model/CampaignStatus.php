<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

enum CampaignStatus: string
{
    case Draft = 'draft';
    case Frozen = 'frozen';
    case Started = 'started';
    case Stopped = 'stopped';
    case Ended = 'ended';

    #[\NoDiscard]
    public function followsTheTags(): bool
    {
        return self::Draft === $this;
    }

    #[\NoDiscard]
    public function hasStarted(): bool
    {
        return in_array($this, [self::Started, self::Stopped, self::Ended], true);
    }

    #[\NoDiscard]
    public function isRunning(): bool
    {
        return self::Started === $this;
    }
}
