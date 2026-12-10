<?php

declare(strict_types=1);

namespace Tests\Core\Application\Sales;

use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Model\Deal;
use Prospecter\Core\Sales\Domain\Model\DealParty;
use Prospecter\Core\Sales\Domain\Model\Engagement;
use Prospecter\Core\Sales\Domain\Model\Opportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Model\OpportunityName;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\Sales\Domain\Port\Interlocutors;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * An opportunity a policy's test reads through its retriever's double: opened with an organization, and possibly
 * with an interlocutor.
 */
final class OpenedOpportunity
{
    private const string AT = '2026-12-01 09:00 UTC';

    public static function with(string $id, string $accountId, string $memberId, string $organization, ?string $interlocutor = null): Opportunity
    {
        $gesture = new Gesture(new AccountId($accountId), new MemberId($memberId), new \DateTimeImmutable(self::AT));
        $deal = new Deal(
            OpportunityName::of($id),
            new DealParty(new OrganizationId($organization), $organization),
            null,
            null === $interlocutor ? null : new ContactId($interlocutor),
            Engagement::of(null, null, null),
        );

        return Opportunity::open($gesture, new OpportunityId($id), $deal, self::everyoneAContact());
    }

    private static function everyoneAContact(): Interlocutors
    {
        return new class implements Interlocutors {
            public function isAContactOf(AccountId $accountId, ContactId $contact, OrganizationId $organization): bool
            {
                return true;
            }
        };
    }
}
