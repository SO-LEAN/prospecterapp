<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\FollowUpSheet;
use Prospecter\Core\Prospecting\Application\Organization\AccountFollowUps;
use Prospecter\Core\Prospecting\Application\Port\AccountFollowUpsRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the follow-ups the in-memory repository saved, with the names of the organizations the account still
 * prospects, as the adapter reads the table's items.
 */
final readonly class InMemoryAccountFollowUpsRetriever implements AccountFollowUpsRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function of(AccountId $accountId): AccountFollowUps
    {
        $followUps = array_map(FollowUpSheets::of(...), $this->database->followUpsOf($accountId));

        return new AccountFollowUps($followUps, $this->namesOf($accountId, $followUps));
    }

    /**
     * @param list<FollowUpSheet> $followUps
     *
     * @return array<string, string>
     */
    private function namesOf(AccountId $accountId, array $followUps): array
    {
        $names = [];
        foreach ($followUps as $followUp) {
            $organization = $this->database->organization($followUp->organizationId);
            if ($organization?->isProspectedBy($accountId) ?? false) {
                $names[$followUp->organizationId] = self::nameOf($organization);
            }
        }

        return $names;
    }

    private static function nameOf(Organization $organization): string
    {
        return StateOf::the($organization)->object('legalIdentity', LegalIdentity::class)->fullName();
    }
}
