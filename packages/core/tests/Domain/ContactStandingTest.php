<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Domain\Model\ContactStanding;

final class ContactStandingTest extends TestCase
{
    public function testAContactTheAccountNoLongerKnowsHasNoStanding(): void
    {
        $kept = ContactStanding::from(null, new \DateTimeImmutable('2026-11-02 09:00'), null, false);

        $this->assertNull(ContactStanding::from($kept, null, null, false));
    }

    public function testItKeepsTheEarliestMomentItKnewTheContact(): void
    {
        $kept = ContactStanding::from(null, new \DateTimeImmutable('2026-11-02 09:00'), null, false);

        $this->assertEquals(new \DateTimeImmutable('2026-11-02 09:00'), ContactStanding::from($kept, new \DateTimeImmutable('2026-12-01 10:00'), null, false)?->knownSince);
    }

    public function testAnEarlierMomentReplacesTheKeptOne(): void
    {
        $kept = ContactStanding::from(null, new \DateTimeImmutable('2026-12-01 10:00'), null, false);

        $this->assertEquals(new \DateTimeImmutable('2026-11-02 09:00'), ContactStanding::from($kept, new \DateTimeImmutable('2026-11-02 09:00'), null, false)?->knownSince);
    }
}
