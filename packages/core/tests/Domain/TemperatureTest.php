<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Domain\Model\Temperature;

final class TemperatureTest extends TestCase
{
    private const string READING = '2026-12-01 10:00';

    public function testWithoutAConversationThereIsNoTemperature(): void
    {
        $this->assertSame(Temperature::None, Temperature::since(null, new \DateTimeImmutable(self::READING)));
    }

    public function testItCountsTheDaysOnTheReadersClock(): void
    {
        $lateInTheEveningInParis = new \DateTimeImmutable('2026-11-16 23:30', new \DateTimeZone('UTC'));

        $this->assertSame(Temperature::Warm, Temperature::since($lateInTheEveningInParis, new \DateTimeImmutable('2026-12-01 10:00', new \DateTimeZone('Europe/Paris'))));
    }

    #[DataProvider('conversations')]
    public function testItCoolsDownWithTheDaysSinceTheLastConversation(string $lastConversation, Temperature $temperature): void
    {
        $this->assertSame($temperature, Temperature::since(new \DateTimeImmutable($lastConversation), new \DateTimeImmutable(self::READING)));
    }

    /**
     * @return iterable<string, array{string, Temperature}>
     */
    public static function conversations(): iterable
    {
        yield 'six days ago' => ['2026-11-25 09:00', Temperature::Warm];
        yield 'fourteen days ago' => ['2026-11-17 23:00', Temperature::Warm];
        yield 'fifteen days ago' => ['2026-11-16 08:00', Temperature::Mild];
        yield 'one month ago' => ['2026-11-01 08:00', Temperature::Mild];
        yield 'one month and a day ago' => ['2026-10-31 18:00', Temperature::Cool];
        yield 'three months ago' => ['2026-09-01 08:00', Temperature::Cool];
        yield 'three months and a day ago' => ['2026-08-31 18:00', Temperature::Cold];
    }

    public function testWarmHoldsTheConversationsOfTheLastFourteenDaysOnTheReadersClock(): void
    {
        $period = Temperature::Warm->conversationsAt(new \DateTimeImmutable('2026-12-01 10:00', new \DateTimeZone('Europe/Paris')));

        $this->assertEquals([new \DateTimeImmutable('2026-11-17 00:00', new \DateTimeZone('Europe/Paris')), null], [$period?->since, $period?->before]);
    }

    public function testMildHoldsTheConversationsFromAMonthAgoToFifteenDaysAgo(): void
    {
        $period = Temperature::Mild->conversationsAt(new \DateTimeImmutable(self::READING));

        $this->assertEquals([new \DateTimeImmutable('2026-11-01 00:00'), new \DateTimeImmutable('2026-11-17 00:00')], [$period?->since, $period?->before]);
    }

    public function testCoolHoldsTheConversationsFromThreeMonthsAgoToAMonthAgo(): void
    {
        $period = Temperature::Cool->conversationsAt(new \DateTimeImmutable(self::READING));

        $this->assertEquals([new \DateTimeImmutable('2026-09-01 00:00'), new \DateTimeImmutable('2026-11-01 00:00')], [$period?->since, $period?->before]);
    }

    public function testColdHoldsTheConversationsBeforeThreeMonthsAgo(): void
    {
        $period = Temperature::Cold->conversationsAt(new \DateTimeImmutable(self::READING));

        $this->assertEquals([null, new \DateTimeImmutable('2026-09-01 00:00')], [$period?->since, $period?->before]);
    }

    public function testNoConversationGivesHot(): void
    {
        $this->assertNull(Temperature::Hot->conversationsAt(new \DateTimeImmutable(self::READING)));
    }

    public function testNoConversationGivesNone(): void
    {
        $this->assertNull(Temperature::None->conversationsAt(new \DateTimeImmutable(self::READING)));
    }
}
