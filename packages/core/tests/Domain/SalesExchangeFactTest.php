<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Sales\Domain\Model\ExchangeFact;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final class SalesExchangeFactTest extends TestCase
{
    private const string ACCOUNT = '019a0000-0000-7000-8000-0000000000a1';
    private const string CALL = '019a0000-0000-7000-8000-000000000001';

    #[DataProvider('successions')]
    public function testAFactReplacesTheKeptOneOnlyWhenItIsLater(?ExchangeFact $kept, ExchangeFact $received, bool $replaces): void
    {
        $this->assertSame($replaces, $received->replaces($kept));
    }

    public function testAnExchangeIsHeldAtTheMomentItWasNoted(): void
    {
        $this->assertEquals(new \DateTimeImmutable('2026-12-08T10:00:00+00:00'), self::planned(1)->heldAt());
    }

    public function testACancelledExchangeIsHeldAtNoMoment(): void
    {
        $this->assertNull(new ExchangeFact(new AccountId(self::ACCOUNT), new ExchangeId(self::CALL), 2, true, 'cancelled', new \DateTimeImmutable('2026-12-08T10:00:00+00:00'))->heldAt());
    }

    /**
     * @return iterable<string, array{?ExchangeFact, ExchangeFact, bool}>
     */
    public static function successions(): iterable
    {
        yield 'none kept' => [null, self::planned(1), true];
        yield 'a higher revision' => [self::planned(2), self::planned(3), true];
        yield 'the same revision, received twice' => [self::planned(2), self::planned(2), false];
        yield 'a lower revision, arriving late' => [self::planned(3), self::planned(2), false];
        yield 'the erasure after a present fact' => [self::planned(5), self::erased(), true];
        yield 'a present fact after the erasure' => [self::erased(), self::planned(6), false];
        yield 'the erasure received twice' => [self::erased(), self::erased(), false];
    }

    private static function erased(): ExchangeFact
    {
        return new ExchangeFact(new AccountId(self::ACCOUNT), new ExchangeId(self::CALL), 0, false, null, null);
    }

    private static function planned(int $revision): ExchangeFact
    {
        return new ExchangeFact(new AccountId(self::ACCOUNT), new ExchangeId(self::CALL), $revision, true, 'planned', new \DateTimeImmutable('2026-12-08T10:00:00+00:00'));
    }
}
