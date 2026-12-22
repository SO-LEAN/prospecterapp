<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use Prospecter\Core\Prospecting\Application\Contact\ContactFollowUpSheet;
use Prospecter\Core\Prospecting\Application\Contact\ViewLastExchangesOfContacts\LastExchangeWithContact;
use Prospecter\Core\Prospecting\Application\Port\ContactFollowUpRetriever;
use Prospecter\Core\Prospecting\Application\Port\ProspectingStatusesRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactFollowUp;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\OpportunityId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\TrackedExchange;
use Prospecter\Core\Prospecting\Domain\Repository\ContactFollowUpRepository;
use Prospecter\Core\Prospecting\Domain\Repository\FollowUpRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Tests\App\Base\ApiTestCase;

/**
 * The retrievers read the organizations' and the contacts' follow-ups from the items their repositories write,
 * without restoring them (ADR 0088).
 */
class DynamoProspectingStatusesRetrieverTest extends ApiTestCase
{
    public function testTheContactsFollowUpsAreReadWithTheirStatusAndTheirLastExchange(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $contact = new ContactId(self::newIdentity());
        self::service(ContactFollowUpRepository::class)->save(ContactFollowUp::of($accountId, $contact, [self::aCall(ExchangeStatus::Done, '2026-11-17 09:00 UTC')]));

        $followUps = self::service(ContactFollowUpRetriever::class)->ofContacts($accountId, [$contact, new ContactId(self::newIdentity())]);

        $this->assertEquals([new ContactFollowUpSheet($contact->value, 'inConversation', new LastExchangeWithContact(new \DateTimeImmutable('2026-11-17 09:00 UTC'), 'call'))], $followUps->followUps);
    }

    public function testAContactFollowUpWithoutAnExchangeHeldHasNoLastExchange(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $contact = new ContactId(self::newIdentity());
        self::service(ContactFollowUpRepository::class)->save(ContactFollowUp::of($accountId, $contact, [self::aCall(ExchangeStatus::Planned, '2026-11-17 09:00 UTC')]));

        $followUps = self::service(ContactFollowUpRetriever::class)->ofContacts($accountId, [$contact]);

        $this->assertSame([null], array_map(static fn (ContactFollowUpSheet $followUp): ?LastExchangeWithContact => $followUp->lastExchange, $followUps->followUps));
    }

    public function testTheStatusesOfAnAccountsOrganizationsAndContactsAreRead(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $client = new OrganizationId(self::newIdentity());
        $contact = new ContactId(self::newIdentity());
        self::service(FollowUpRepository::class)->save(FollowUp::of($accountId, $client, [], [])->wonThrough([new OpportunityId(self::newIdentity())]));
        self::service(ContactFollowUpRepository::class)->save(ContactFollowUp::of($accountId, $contact, [self::aCall(ExchangeStatus::Done, '2026-11-17 09:00 UTC')]));
        $unknown = new OrganizationId(self::newIdentity());

        $statuses = self::service(ProspectingStatusesRetriever::class)->of($accountId, [$client, $unknown], [$contact]);

        $this->assertSame(
            [[$client->value => 'client', $unknown->value => 'neverContacted'], [$contact->value => 'inConversation']],
            [$statuses->ofOrganizations([$client->value, $unknown->value]), $statuses->ofContacts([$contact->value])],
        );
    }

    private static function aCall(ExchangeStatus $status, string $at): TrackedExchange
    {
        return new TrackedExchange(new ExchangeId(self::newIdentity()), $status, new \DateTimeImmutable($at), Channel::Call, Direction::Outbound);
    }
}
