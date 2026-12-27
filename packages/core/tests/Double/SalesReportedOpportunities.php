<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OpenOpportunity;
use Prospecter\Core\Prospecting\Domain\Model\OpportunityId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationOpportunities;
use Prospecter\Core\Prospecting\Domain\Port\ReportedOpportunities;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\KeptOpportunityFacts;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\ListOpportunityFacts;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\ListOpportunityFactsService;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\OpportunityFactsResponse;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The API's anticorruption layer, for the scenarios (ADR 0045, 0089, 0263). It reads the facts that Sales lists, slice
 * by slice, and keeps the opportunities won and those still open, with their interlocutor, by the organization each
 * deals with.
 */
final readonly class SalesReportedOpportunities implements ReportedOpportunities
{
    private const int SLICE = 100;
    private const string WON = 'won';

    public function __construct(private ListOpportunityFactsService $listOpportunityFactsService)
    {
    }

    public function byOrganizationOf(AccountId $accountId): array
    {
        $won = [];
        $open = [];
        $after = null;

        do {
            $kept = new KeptOpportunityFacts();
            ($this->listOpportunityFactsService)(new ListOpportunityFacts($accountId->value, $after, self::SLICE), $kept);

            foreach ($kept->facts as $facts) {
                if (null === $facts->organizationId) {
                    continue;
                }

                match ($facts->outcome) {
                    self::WON => $won[$facts->organizationId][] = new OpportunityId($facts->opportunityId),
                    null => $open[$facts->organizationId][] = self::openOpportunityOf($facts),
                    default => null,
                };
            }

            $after = $kept->next;
        } while (null !== $after);

        return self::byOrganization($won, $open);
    }

    private static function openOpportunityOf(OpportunityFactsResponse $facts): OpenOpportunity
    {
        return new OpenOpportunity(new OpportunityId($facts->opportunityId), null === $facts->interlocutorId ? null : new ContactId($facts->interlocutorId), $facts->revision);
    }

    /**
     * @param array<string, list<OpportunityId>>   $won
     * @param array<string, list<OpenOpportunity>> $open
     *
     * @return array<string, OrganizationOpportunities>
     */
    private static function byOrganization(array $won, array $open): array
    {
        $organizations = array_keys($won + $open);

        return array_combine($organizations, array_map(static fn (string $organization): OrganizationOpportunities => new OrganizationOpportunities($won[$organization] ?? [], $open[$organization] ?? []), $organizations));
    }
}
