<?php

declare(strict_types=1);

namespace Tests\PHPStan\EventStorming;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Booking\Domain\Port\ConnectedCalendars;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\PHPStan\EventStorming\ActorPorts;
use Prospecter\PHPStan\EventStorming\ClassName;

final class ActorPortsTest extends TestCase
{
    public function testAPortThatOnlyFindsWhoActsIdentifiesTheActor(): void
    {
        self::assertTrue(ActorPorts::identify(Prospectors::class));
    }

    public function testAPortThatTellsSomethingAboutTheUseCaseDoesNotIdentifyTheActor(): void
    {
        self::assertFalse(ActorPorts::identify(ConnectedCalendars::class));
    }

    public function testEachPortItNamesIsAPortOfTheCore(): void
    {
        $notPorts = array_filter(ActorPorts::ALL, static fn (string $port): bool => !interface_exists($port) || !new ClassName($port)->isAPort());

        self::assertSame([], array_values($notPorts));
    }
}
