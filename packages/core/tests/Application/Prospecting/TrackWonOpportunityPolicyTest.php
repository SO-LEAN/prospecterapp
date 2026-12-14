<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\Organization\TrackWonOpportunity\TrackWonOpportunity;
use Prospecter\Core\Prospecting\Application\Policy\TrackWonOpportunityPolicy;
use Prospecter\Core\Sales\Contract\Event\OpportunityFactsChanged;

/**
 * An opportunity won, or erased, recomputes the follow-up of the organization it deals with. Nothing else does.
 */
final class TrackWonOpportunityPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string OPPORTUNITY = '01960000-0000-7000-8000-000000000002';
    private const string ORGANIZATION = '01960000-0000-7000-8000-000000000003';
    private const string AT = '2026-12-14 16:30 UTC';

    public function testAWonOpportunityCountsForItsOrganization(): void
    {
        $this->assertEquals(
            new TrackWonOpportunity(self::ACCOUNT, self::ORGANIZATION, self::OPPORTUNITY, true, new \DateTimeImmutable(self::AT)),
            new TrackWonOpportunityPolicy()(self::facts(present: true, outcome: 'won')),
        );
    }

    public function testAnErasedOpportunityNoLongerCountsForItsOrganization(): void
    {
        $this->assertEquals(
            new TrackWonOpportunity(self::ACCOUNT, self::ORGANIZATION, self::OPPORTUNITY, false, new \DateTimeImmutable(self::AT)),
            new TrackWonOpportunityPolicy()(self::facts(present: false, outcome: null)),
        );
    }

    public function testAnOpenOpportunityAsksForNothing(): void
    {
        $this->assertNull(new TrackWonOpportunityPolicy()(self::facts(present: true, outcome: null)));
    }

    public function testALostOpportunityAsksForNothing(): void
    {
        $this->assertNull(new TrackWonOpportunityPolicy()(self::facts(present: true, outcome: 'lost')));
    }

    public function testAFactWithoutItsOrganizationAsksForNothing(): void
    {
        $this->assertNull(new TrackWonOpportunityPolicy()(self::facts(present: false, outcome: null, organization: null)));
    }

    private static function facts(bool $present, ?string $outcome, ?string $organization = self::ORGANIZATION): OpportunityFactsChanged
    {
        $at = new \DateTimeImmutable(self::AT);

        return new OpportunityFactsChanged(self::ACCOUNT, self::OPPORTUNITY, $present ? 3 : 0, $present, [], [], $outcome, null, null === $outcome ? null : $at, $at, $organization);
    }
}
