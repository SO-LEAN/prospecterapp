<?php

declare(strict_types=1);

namespace Tests\Core\Application\Sales;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Contract\Event\ExchangeFactsChanged;
use Prospecter\Core\Sales\Application\Opportunity\LinkExchangeToItsOnlyOpenOpportunity\LinkExchangeToItsOnlyOpenOpportunity;
use Prospecter\Core\Sales\Application\Policy\LinkExchangeToItsOnlyOpenOpportunityPolicy;

/**
 * Only an exchange's creation, its first facts, links it to the only open opportunity of its organizations.
 */
final class LinkExchangeToItsOnlyOpenOpportunityPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string EXCHANGE = '01960000-0000-7000-8000-000000000002';
    private const string AT = '2026-12-10 09:00 UTC';

    public function testANewExchangeIsLinkedToItsOnlyOpenOpportunity(): void
    {
        $created = new ExchangeFactsChanged(self::ACCOUNT, self::EXCHANGE, 1, true, 'done', new \DateTimeImmutable(self::AT), new \DateTimeImmutable(self::AT));

        $this->assertEquals(new LinkExchangeToItsOnlyOpenOpportunity(self::ACCOUNT, self::EXCHANGE, new \DateTimeImmutable(self::AT)), new LinkExchangeToItsOnlyOpenOpportunityPolicy()($created));
    }

    public function testAChangedExchangeIsLinkedNowhere(): void
    {
        $changed = new ExchangeFactsChanged(self::ACCOUNT, self::EXCHANGE, 2, true, 'done', new \DateTimeImmutable(self::AT), new \DateTimeImmutable(self::AT));

        $this->assertNull(new LinkExchangeToItsOnlyOpenOpportunityPolicy()($changed));
    }

    public function testAnErasedExchangeIsLinkedNowhere(): void
    {
        $erased = new ExchangeFactsChanged(self::ACCOUNT, self::EXCHANGE, 1, false, null, null, new \DateTimeImmutable(self::AT));

        $this->assertNull(new LinkExchangeToItsOnlyOpenOpportunityPolicy()($erased));
    }
}
