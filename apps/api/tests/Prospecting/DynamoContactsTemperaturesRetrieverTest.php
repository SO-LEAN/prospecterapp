<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use App\Prospecting\Persistence\FollowUpKeys;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Port\ContactsTemperaturesRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactFollowUp;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\OpenOpportunity;
use Prospecter\Core\Prospecting\Domain\Model\OpportunityId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\TrackedExchange;
use Prospecter\Core\Prospecting\Domain\Repository\ContactFollowUpRepository;
use Prospecter\Core\Prospecting\Domain\Repository\FollowUpRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Tests\App\Base\ApiTestCase;

class DynamoContactsTemperaturesRetrieverTest extends ApiTestCase
{
    private const string LAST_CONVERSATION = '2026-11-17 09:00 UTC';

    public function testEachContactAskedComesWithTheLastConversationOfItsFollowUpInTheAccount(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $ada = new ContactId(self::newIdentity());
        $alone = new ContactId(self::newIdentity());
        $elsewhere = new ContactId(self::newIdentity());
        $this->talkedTo($accountId, $ada);
        $this->talkedTo(new AccountId(self::newIdentity()), $elsewhere);

        $temperatures = self::service(ContactsTemperaturesRetriever::class)->of($accountId, [$alone, $ada, $elsewhere]);

        $this->assertEquals([$alone->value => null, $ada->value => new \DateTimeImmutable(self::LAST_CONVERSATION), $elsewhere->value => null], $temperatures->lastConversations);
    }

    public function testAFollowUpKeptBeforeItsLastConversationHasNone(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $ada = new ContactId(self::newIdentity());
        $this->talkedTo($accountId, $ada);
        $item = self::tableOf('prospecting')->item(FollowUpKeys::ofContactsOf($accountId->value), FollowUpKeys::contact($ada->value)) ?? [];
        $document = Typed::document($item['followUp'] ?? null);
        unset($document['lastConversation']);
        self::tableOf('prospecting')->batch([['followUp' => $document] + $item]);

        $this->assertSame([$ada->value => null], self::service(ContactsTemperaturesRetriever::class)->of($accountId, [$ada])->lastConversations);
    }

    public function testTheInterlocutorsOfTheAccountsOpenOpportunitiesAreRead(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $ada = new ContactId(self::newIdentity());
        $this->opensAnOpportunity($accountId, new OpenOpportunity(new OpportunityId(self::newIdentity()), $ada));
        $this->opensAnOpportunity($accountId, new OpenOpportunity(new OpportunityId(self::newIdentity())));
        $this->opensAnOpportunity(new AccountId(self::newIdentity()), new OpenOpportunity(new OpportunityId(self::newIdentity()), new ContactId(self::newIdentity())));

        $this->assertSame([$ada->value], self::service(ContactsTemperaturesRetriever::class)->of($accountId, [$ada])->interlocutorsOfOpenOpportunities);
    }

    private function talkedTo(AccountId $accountId, ContactId $contact): void
    {
        $call = new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Done, new \DateTimeImmutable(self::LAST_CONVERSATION), Channel::Call, Direction::Outbound);
        self::service(ContactFollowUpRepository::class)->save(ContactFollowUp::of($accountId, $contact, [$call]));
    }

    private function opensAnOpportunity(AccountId $accountId, OpenOpportunity $opportunity): void
    {
        self::service(FollowUpRepository::class)->save(FollowUp::of($accountId, new OrganizationId(self::newIdentity()), [], [])->opening($opportunity));
    }
}
