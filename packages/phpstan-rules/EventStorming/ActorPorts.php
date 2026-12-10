<?php

declare(strict_types=1);

namespace Prospecter\PHPStan\EventStorming;

use Prospecter\Core\Booking\Domain\Port\Hosts;
use Prospecter\Core\Campaigns\Domain\Port\Campaigners;
use Prospecter\Core\Connectors\Domain\Port\AccountMembers;
use Prospecter\Core\Connectors\Domain\Port\MemberFirstNames;
use Prospecter\Core\PersonalData\Domain\Port\Readers;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\Sales\Domain\Port\Sellers;

/**
 * The ports that only find who acts: the member, their account, their right. The actor's post-it names them, and no
 * step carries them.
 */
final class ActorPorts
{
    public const array ALL = [
        Hosts::class,
        Campaigners::class,
        AccountMembers::class,
        MemberFirstNames::class,
        Readers::class,
        Prospectors::class,
        Sellers::class,
    ];

    public static function identify(string $port): bool
    {
        return \in_array($port, self::ALL, true);
    }
}
