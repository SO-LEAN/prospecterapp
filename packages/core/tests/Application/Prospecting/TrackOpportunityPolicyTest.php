<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\Organization\TrackOpportunity\TrackOpportunity;
use Prospecter\Core\Prospecting\Application\Policy\TrackOpportunityPolicy;
use Prospecter\Core\Sales\Contract\Event\OpportunityFactsChanged;

/**
 * Each fact about an opportunity recomputes the follow-up of the organization it deals with: open, won, lost or erased.
 * A fact that names no organization does not.
 */
final class TrackOpportunityPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string OPPORTUNITY = '01960000-0000-7000-8000-000000000002';
    private const string ORGANIZATION = '01960000-0000-7000-8000-000000000003';
    private const string INTERLOCUTOR = '01960000-0000-7000-8000-000000000004';
    private const string AT = '2026-12-14 16:30 UTC';

    public function testAWonOpportunityCountsForItsOrganization(): void
    {
        $this->assertEquals(
            self::tracking('won', 3),
            new TrackOpportunityPolicy()(self::facts(present: true, outcome: 'won')),
        );
    }

    public function testAnErasedOpportunityNoLongerCountsForItsOrganization(): void
    {
        $this->assertEquals(
            self::tracking('erased', 0),
            new TrackOpportunityPolicy()(self::facts(present: false, outcome: null)),
        );
    }

    public function testAnOpenOpportunityCountsForItsOrganization(): void
    {
        $this->assertEquals(self::tracking('open', 3), new TrackOpportunityPolicy()(self::facts(present: true, outcome: null)));
    }

    public function testALostOpportunityNoLongerCountsForItsOrganization(): void
    {
        $this->assertEquals(self::tracking('lost', 3), new TrackOpportunityPolicy()(self::facts(present: true, outcome: 'lost')));
    }

    public function testTheTrackingNamesTheInterlocutor(): void
    {
        $this->assertSame(self::INTERLOCUTOR, new TrackOpportunityPolicy()(self::facts(present: true, outcome: null, interlocutor: self::INTERLOCUTOR))?->interlocutorId);
    }

    public function testAFactWithoutItsOrganizationAsksForNothing(): void
    {
        $this->assertNull(new TrackOpportunityPolicy()(self::facts(present: false, outcome: null, organization: null)));
    }

    private static function tracking(string $state, int $revision): TrackOpportunity
    {
        return new TrackOpportunity(
            accountId: self::ACCOUNT,
            organizationId: self::ORGANIZATION,
            opportunityId: self::OPPORTUNITY,
            state: $state,
            revision: $revision,
            executedAt: new \DateTimeImmutable(self::AT),
        );
    }

    private static function facts(bool $present, ?string $outcome, ?string $organization = self::ORGANIZATION, ?string $interlocutor = null): OpportunityFactsChanged
    {
        $at = new \DateTimeImmutable(self::AT);

        return new OpportunityFactsChanged(self::ACCOUNT, self::OPPORTUNITY, $present ? 3 : 0, $present, [], [], $outcome, null, null === $outcome ? null : $at, $at, $organization, $interlocutor);
    }
}
