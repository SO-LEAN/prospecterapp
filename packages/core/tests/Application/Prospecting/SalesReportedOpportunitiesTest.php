<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Domain\Model\OpportunityId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationOpportunities;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\ListOpportunityFacts;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\ListOpportunityFactsOutput;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\ListOpportunityFactsService;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\OpportunityFactsResponse;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Tests\Core\Double\SalesReportedOpportunities;

/**
 * The double has the same code as the API's anticorruption layer: it reads every slice Sales gives, and keeps the
 * opportunities won and those still open, by the organization each deals with.
 */
final class SalesReportedOpportunitiesTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string ORGANIZATION = '01960000-0000-7000-8000-000000000002';
    private const string ANOTHER_ORGANIZATION = '01960000-0000-7000-8000-000000000003';
    private const string FIRST_WON = '01960000-0000-7000-8000-000000000004';
    private const string OPEN = '01960000-0000-7000-8000-000000000005';
    private const string LOST = '01960000-0000-7000-8000-000000000006';
    private const string SECOND_WON = '01960000-0000-7000-8000-000000000007';
    private const string ELSEWHERE_WON = '01960000-0000-7000-8000-000000000008';
    private const string WITHOUT_ORGANIZATION = '01960000-0000-7000-8000-000000000009';

    public function testTheOpportunitiesWonAndOpenAreKeptByOrganizationAcrossTheSlices(): void
    {
        $sales = self::slices(
            [self::fact(self::FIRST_WON, self::ORGANIZATION, 'won'), self::fact(self::OPEN, self::ORGANIZATION, null)],
            [self::fact(self::LOST, self::ORGANIZATION, 'lost'), self::fact(self::SECOND_WON, self::ORGANIZATION, 'won'), self::fact(self::ELSEWHERE_WON, self::ANOTHER_ORGANIZATION, 'won')],
            [self::fact(self::WITHOUT_ORGANIZATION, null, 'won')],
        );

        $this->assertEquals([
            self::ORGANIZATION => new OrganizationOpportunities(won: [new OpportunityId(self::FIRST_WON), new OpportunityId(self::SECOND_WON)], open: [new OpportunityId(self::OPEN)]),
            self::ANOTHER_ORGANIZATION => new OrganizationOpportunities(won: [new OpportunityId(self::ELSEWHERE_WON)], open: []),
        ], new SalesReportedOpportunities($sales)->byOrganizationOf(new AccountId(self::ACCOUNT)));
    }

    private static function fact(string $opportunity, ?string $organization, ?string $outcome): OpportunityFactsResponse
    {
        return new OpportunityFactsResponse($opportunity, $organization, 1, true, [], [], $outcome, null, null);
    }

    /**
     * Sales as a service that gives these slices, one after the other, each slice's cursor naming the next one.
     *
     * @param list<OpportunityFactsResponse> ...$slices
     */
    private static function slices(array ...$slices): ListOpportunityFactsService
    {
        return new readonly class(array_values($slices)) implements ListOpportunityFactsService {
            /**
             * @param list<list<OpportunityFactsResponse>> $slices
             */
            public function __construct(private array $slices)
            {
            }

            public function __invoke(ListOpportunityFacts $query, ListOpportunityFactsOutput $output): void
            {
                $slice = null === $query->after ? 0 : (int) $query->after;
                $output->present($this->slices[$slice], array_key_exists($slice + 1, $this->slices) ? (string) ($slice + 1) : null);
            }
        };
    }
}
