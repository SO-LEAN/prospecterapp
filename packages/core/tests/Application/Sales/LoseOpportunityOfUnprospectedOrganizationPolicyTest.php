<?php

declare(strict_types=1);

namespace Tests\Core\Application\Sales;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Contract\Event\OrganizationFactsChanged;
use Prospecter\Core\Sales\Application\Opportunity\LoseOpportunityOfUnprospectedOrganization\LoseOpportunityOfUnprospectedOrganization;
use Prospecter\Core\Sales\Application\Policy\LoseOpportunityOfUnprospectedOrganizationPolicy;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryOpportunitiesRetriever;
use Tests\Core\Double\InMemoryOpportunityRepository;

/**
 * When the account no longer prospects an organization, each opportunity dealing with it gets its command (ADR 0243).
 */
final class LoseOpportunityOfUnprospectedOrganizationPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string MEMBER = '01960000-0000-7000-8000-000000000005';
    private const string ORGANIZATION = '01960000-0000-7000-8000-000000000002';
    private const string ANOTHER_ORGANIZATION = '01960000-0000-7000-8000-000000000006';
    private const string FIRST = '01960000-0000-7000-8000-000000000003';
    private const string SECOND = '01960000-0000-7000-8000-000000000004';
    private const string ELSEWHERE = '01960000-0000-7000-8000-000000000007';
    private const string AT = '2026-12-14 16:30 UTC';

    private InMemoryDatabase $database;

    protected function setUp(): void
    {
        $this->database = new InMemoryDatabase();
        $opportunities = new InMemoryOpportunityRepository($this->database);
        $opportunities->save(OpenedOpportunity::with(self::FIRST, self::ACCOUNT, self::MEMBER, self::ORGANIZATION));
        $opportunities->save(OpenedOpportunity::with(self::SECOND, self::ACCOUNT, self::MEMBER, self::ORGANIZATION));
        $opportunities->save(OpenedOpportunity::with(self::ELSEWHERE, self::ACCOUNT, self::MEMBER, self::ANOTHER_ORGANIZATION));
    }

    public function testEachOpportunityOfAnOrganizationNoLongerProspectedGetsItsCommand(): void
    {
        $this->assertEquals(
            [
                self::FIRST => $this->losing(self::FIRST),
                self::SECOND => $this->losing(self::SECOND),
            ],
            $this->policy()($this->factsOf(self::ORGANIZATION, present: false)),
        );
    }

    public function testAnOrganizationWithoutOpportunitySendsNothing(): void
    {
        $this->assertSame([], $this->policy()($this->factsOf('01960000-0000-7000-8000-000000000008', present: false)));
    }

    public function testAnOrganizationStillProspectedChangesNothing(): void
    {
        $this->assertSame([], $this->policy()($this->factsOf(self::ORGANIZATION, present: true)));
    }

    private function policy(): LoseOpportunityOfUnprospectedOrganizationPolicy
    {
        return new LoseOpportunityOfUnprospectedOrganizationPolicy(new InMemoryOpportunitiesRetriever($this->database));
    }

    private function factsOf(string $organization, bool $present): OrganizationFactsChanged
    {
        return new OrganizationFactsChanged(self::ACCOUNT, $organization, $present ? 4 : 0, $present, $present, [], null, null, new \DateTimeImmutable(self::AT));
    }

    private function losing(string $opportunity): LoseOpportunityOfUnprospectedOrganization
    {
        return new LoseOpportunityOfUnprospectedOrganization(self::ACCOUNT, $opportunity, new \DateTimeImmutable(self::AT));
    }
}
