<?php

declare(strict_types=1);

namespace Tests\Core\Application\Sales;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Contract\Event\OrganizationFactsChanged;
use Prospecter\Core\Sales\Application\Opportunity\LoseOpportunityOfUnprospectedOrganization\LoseOpportunityOfUnprospectedOrganization;
use Prospecter\Core\Sales\Application\Policy\LoseOpportunityOfUnprospectedOrganizationPolicy;
use Prospecter\Core\Sales\Application\Port\OpportunitiesOfOrganizationRetriever;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * When the account no longer prospects an organization, each opportunity dealing with it gets its command (ADR 0243).
 */
final class LoseOpportunityOfUnprospectedOrganizationPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string ORGANIZATION = '01960000-0000-7000-8000-000000000002';
    private const string FIRST = '01960000-0000-7000-8000-000000000003';
    private const string SECOND = '01960000-0000-7000-8000-000000000004';
    private const string AT = '2026-12-14 16:30 UTC';

    public function testEachOpportunityOfAnOrganizationNoLongerProspectedGetsItsCommand(): void
    {
        $terminal = new OrganizationFactsChanged(self::ACCOUNT, self::ORGANIZATION, 0, false, false, [], null, null, new \DateTimeImmutable(self::AT));

        $this->assertEquals(
            [
                self::FIRST => new LoseOpportunityOfUnprospectedOrganization(self::ACCOUNT, self::FIRST, new \DateTimeImmutable(self::AT)),
                self::SECOND => new LoseOpportunityOfUnprospectedOrganization(self::ACCOUNT, self::SECOND, new \DateTimeImmutable(self::AT)),
            ],
            new LoseOpportunityOfUnprospectedOrganizationPolicy($this->dealingWith(self::ORGANIZATION, [self::FIRST, self::SECOND]))($terminal),
        );
    }

    public function testAnOrganizationStillProspectedChangesNothing(): void
    {
        $present = new OrganizationFactsChanged(self::ACCOUNT, self::ORGANIZATION, 4, true, true, [], '75056', 'FR', new \DateTimeImmutable(self::AT));

        $this->assertSame([], new LoseOpportunityOfUnprospectedOrganizationPolicy($this->dealingWith(self::ORGANIZATION, [self::FIRST]))($present));
    }

    /**
     * @param list<string> $opportunities
     */
    private function dealingWith(string $organization, array $opportunities): OpportunitiesOfOrganizationRetriever
    {
        return new readonly class($organization, $opportunities) implements OpportunitiesOfOrganizationRetriever {
            /**
             * @param list<string> $opportunities
             */
            public function __construct(private string $organization, private array $opportunities)
            {
            }

            public function dealingWith(AccountId $accountId, OrganizationId $organization): array
            {
                return $organization->value === $this->organization ? $this->opportunities : [];
            }
        };
    }
}
