<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Rule;

use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;

final readonly class AutomaticTags
{
    private const array CHANNELS = ['EMAIL', 'PHONE', 'SMS', 'LINKEDIN'];
    private const string DEPARTMENT = '/^(\d{2}|97\d|2[AB])$/';

    #[\NoDiscard]
    public static function reserve(string $name): bool
    {
        return in_array($name, self::CHANNELS, true)
            || 1 === preg_match(self::DEPARTMENT, $name)
            || GeographicTags::reserve($name)
            || ProspectingStatus::namesATag($name);
    }
}
