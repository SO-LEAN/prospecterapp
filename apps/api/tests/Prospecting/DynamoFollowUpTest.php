<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use App\Prospecting\Persistence\FollowUpKeys;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Agenda\ConsultHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Application\Port\FollowUpSourceRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\Due;
use Prospecter\Core\Prospecting\Domain\Model\Duration;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\Milestone;
use Prospecter\Core\Prospecting\Domain\Model\Noting;
use Prospecter\Core\Prospecting\Domain\Model\OpenOpportunity;
use Prospecter\Core\Prospecting\Domain\Model\OpportunityId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\ProspectingStatus;
use Prospecter\Core\Prospecting\Domain\Model\Temperature;
use Prospecter\Core\Prospecting\Domain\Model\TrackedExchange;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\Prospecting\Domain\Repository\FollowUpRepository;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * An organization's follow-up, kept in its account's partition, and the exchanges it is computed from, read from the
 * organization's timeline.
 */
class DynamoFollowUpTest extends ApiTestCase
{
    private const string NOW = '2026-11-20 10:00 UTC';

    public function testAFollowUpIsReadAsItWasSaved(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $organization = new OrganizationId(self::newIdentity());
        $exchanges = [
            new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Done, new \DateTimeImmutable('2026-11-17 09:00 UTC'), Channel::Call, Direction::Outbound),
            new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Planned, new \DateTimeImmutable('2026-11-29 18:45 UTC'), Channel::VideoCall, Direction::Outbound),
        ];
        $followUp = FollowUp::of($accountId, $organization, $exchanges, [new Due('2026-11-25'), new Due('2026-11-21', '09:00')]);

        self::service(FollowUpRepository::class)->save($followUp);

        $this->assertEquals([$followUp], self::service(FollowUpRepository::class)->ofOrganizations($accountId, [$organization, new OrganizationId(self::newIdentity())]));
    }

    public function testAFollowUpIsReadWithItsProspectingStatusAndTheOpportunitiesWonWithItsOrganization(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $organization = new OrganizationId(self::newIdentity());
        $received = new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Done, new \DateTimeImmutable('2026-11-17 09:00 UTC'), Channel::Email, Direction::Inbound);
        $won = [new OpportunityId(self::newIdentity()), new OpportunityId(self::newIdentity())];
        $inConversation = FollowUp::of($accountId, $organization, [$received], []);
        $client = FollowUp::of($accountId, new OrganizationId(self::newIdentity()), [], [])->wonThrough($won)->erasing(new OpportunityId(self::newIdentity()));

        self::service(FollowUpRepository::class)->save($inConversation);
        self::service(FollowUpRepository::class)->save($client);

        $this->assertEqualsCanonicalizing([$inConversation, $client], self::service(FollowUpRepository::class)->ofAccount($accountId));
    }

    public function testAFollowUpIsReadWithItsLastConversationAndTheOpportunitiesOpenAndLostWithItsOrganization(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $organization = new OrganizationId(self::newIdentity());
        $call = new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Done, new \DateTimeImmutable('2026-11-17 09:00 UTC'), Channel::Call, Direction::Outbound);
        $sent = new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Done, new \DateTimeImmutable('2026-11-18 09:00 UTC'), Channel::Email, Direction::Outbound);
        $followUp = FollowUp::of($accountId, $organization, [$call, $sent], [])->opening(new OpenOpportunity(new OpportunityId(self::newIdentity()), new ContactId(self::newIdentity()), 3))->losing(new OpportunityId(self::newIdentity()));

        self::service(FollowUpRepository::class)->save($followUp);

        $this->assertEquals([$followUp], self::service(FollowUpRepository::class)->ofOrganizations($accountId, [$organization]));
    }

    public function testAFollowUpIsReadWithItsMissedCall(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $organization = new OrganizationId(self::newIdentity());
        $missed = new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Missed, new \DateTimeImmutable('2026-11-18 14:00 UTC'), Channel::Call, Direction::Outbound);
        self::service(FollowUpRepository::class)->save(FollowUp::of($accountId, $organization, [$missed], []));

        $kept = self::service(FollowUpRepository::class)->ofOrganizations($accountId, [$organization])[0];

        $this->assertEquals(new Milestone(new \DateTimeImmutable('2026-11-18 14:00 UTC'), Channel::Call), $kept->missedCall());
    }

    public function testAFollowUpKeptBeforeItsMissedCallReadsWithoutOne(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $organization = new OrganizationId(self::newIdentity());
        $missed = new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Missed, new \DateTimeImmutable('2026-11-18 14:00 UTC'), Channel::Call, Direction::Outbound);
        self::service(FollowUpRepository::class)->save(FollowUp::of($accountId, $organization, [$missed], []));
        $item = self::tableOf('prospecting')->item(FollowUpKeys::ofAccount($accountId->value), FollowUpKeys::organization($organization->value)) ?? [];
        $document = Typed::document($item['followUp'] ?? null);
        unset($document['missedCall']);
        self::tableOf('prospecting')->batch([['followUp' => $document] + $item]);

        $kept = self::service(FollowUpRepository::class)->ofOrganizations($accountId, [$organization])[0];

        $this->assertNull($kept->missedCall());
    }

    public function testAFollowUpKeptBeforeTheStatusReadsNeverContactedAndWonWithNothing(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $organization = new OrganizationId(self::newIdentity());
        $received = new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Done, new \DateTimeImmutable('2026-11-17 09:00 UTC'), Channel::Email, Direction::Inbound);
        self::service(FollowUpRepository::class)->save(FollowUp::of($accountId, $organization, [$received], [])->winning(new OpportunityId(self::newIdentity())));
        $item = self::tableOf('prospecting')->item(FollowUpKeys::ofAccount($accountId->value), FollowUpKeys::organization($organization->value)) ?? [];
        $document = Typed::document($item['followUp'] ?? null);
        unset($document['statusByExchanges'], $document['wonOpportunities'], $document['erasedOpportunities']);
        self::tableOf('prospecting')->batch([['followUp' => $document] + $item]);

        $kept = self::service(FollowUpRepository::class)->ofOrganizations($accountId, [$organization])[0];

        $this->assertSame(ProspectingStatus::NeverContacted, $kept->prospectingStatus(), 'neither an exchange nor a won opportunity counts');
    }

    public function testAFollowUpKeptBeforeTheTemperatureReadsWithoutAConversationOrAnOpenOpportunity(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $organization = new OrganizationId(self::newIdentity());
        $call = new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Done, new \DateTimeImmutable('2026-11-17 09:00 UTC'), Channel::Call, Direction::Outbound);
        self::service(FollowUpRepository::class)->save(FollowUp::of($accountId, $organization, [$call], [])->opening(new OpenOpportunity(new OpportunityId(self::newIdentity()))));
        $item = self::tableOf('prospecting')->item(FollowUpKeys::ofAccount($accountId->value), FollowUpKeys::organization($organization->value)) ?? [];
        $document = Typed::document($item['followUp'] ?? null);
        unset($document['lastConversation'], $document['openOpportunities'], $document['lostOpportunities']);
        self::tableOf('prospecting')->batch([['followUp' => $document] + $item]);

        $kept = self::service(FollowUpRepository::class)->ofOrganizations($accountId, [$organization])[0];

        $this->assertSame(Temperature::None, $kept->temperatureAsOf(new \DateTimeImmutable(self::NOW)));
    }

    public function testAFollowUpSavedUnchangedIsNotWrittenAgain(): void
    {
        $followUp = FollowUp::of(new AccountId(self::newIdentity()), new OrganizationId(self::newIdentity()), [], [new Due('2026-11-25')]);

        self::service(FollowUpRepository::class)->save($followUp);
        self::service(FollowUpRepository::class)->save($followUp);

        $this->assertSame(1, self::tableOf('prospecting')->item(FollowUpKeys::ofAccount($followUp->accountId()->value), FollowUpKeys::organization($followUp->organization()->value))['revision'] ?? null);
    }

    public function testAnAccountsFollowUpsAreReadWithoutThoseOfAnotherAccount(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $acme = FollowUp::of($accountId, new OrganizationId(self::newIdentity()), [], []);
        $globex = FollowUp::of($accountId, new OrganizationId(self::newIdentity()), [], [new Due('2026-11-25')]);
        self::service(FollowUpRepository::class)->save($acme);
        self::service(FollowUpRepository::class)->save($globex);
        self::service(FollowUpRepository::class)->save(FollowUp::of(new AccountId(self::newIdentity()), new OrganizationId(self::newIdentity()), [], []));

        $followUps = self::service(FollowUpRepository::class)->ofAccount($accountId);

        $this->assertEqualsCanonicalizing([$acme, $globex], $followUps);
    }

    public function testAFollowUpRemovedIsGone(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $organization = new OrganizationId(self::newIdentity());
        self::service(FollowUpRepository::class)->save(FollowUp::of($accountId, $organization, [], []));

        self::service(FollowUpRepository::class)->remove($accountId, $organization);

        $this->assertSame([], self::service(FollowUpRepository::class)->ofOrganizations($accountId, [$organization]));
    }

    public function testTheSourcesAreThoseToComeAndThoseBackToTheLatestConversation(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $organization = new OrganizationId(self::newIdentity());
        $olderConversation = $this->noted($accountId, $organization, '2026-11-10 09:00 UTC');
        $sentBefore = $this->noted($accountId, $organization, '2026-11-12 09:00 UTC', Channel::Email);
        $latestConversation = $this->noted($accountId, $organization, '2026-11-17 09:00 UTC');
        $sentSince = $this->noted($accountId, $organization, '2026-11-18 09:00 UTC', Channel::Email);
        $leftSince = $this->planned($accountId, $organization, '2026-11-19 09:00 UTC', '2026-11-18 09:00 UTC');
        $toCome = $this->planned($accountId, $organization, '2026-11-29 18:45 UTC', self::NOW);

        $sources = self::service(FollowUpSourceRetriever::class)->exchangesOf($accountId, $organization, new \DateTimeImmutable(self::NOW));

        $this->assertEqualsCanonicalizing([$latestConversation->id()->value, $sentSince->id()->value, $leftSince->id()->value, $toCome->id()->value], array_map(static fn (HeldExchange $exchange): string => $exchange->id, $sources));
        $this->assertNotContains($olderConversation->id()->value, array_map(static fn (HeldExchange $exchange): string => $exchange->id, $sources));
        $this->assertNotContains($sentBefore->id()->value, array_map(static fn (HeldExchange $exchange): string => $exchange->id, $sources));
    }

    public function testAnEmailReceivedIsAConversationThatTheSourcesStopAt(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $organization = new OrganizationId(self::newIdentity());
        $sentBefore = $this->noted($accountId, $organization, '2026-11-12 09:00 UTC', Channel::Email);
        $received = $this->noted($accountId, $organization, '2026-11-17 09:00 UTC', Channel::Email, Direction::Inbound);

        $sources = self::service(FollowUpSourceRetriever::class)->exchangesOf($accountId, $organization, new \DateTimeImmutable(self::NOW));

        $this->assertSame([$received->id()->value], array_map(static fn (HeldExchange $exchange): string => $exchange->id, $sources));
        $this->assertNotSame($sentBefore->id()->value, $sources[0]->id);
    }

    public function testWithoutAConversationEveryExchangeIsASourceBeyondASlice(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $organization = new OrganizationId(self::newIdentity());
        $sent = $this->noted($accountId, $organization, '2026-11-01 09:00 UTC', Channel::Email);

        foreach (range(2, 19) as $day) {
            $this->planned($accountId, $organization, sprintf('2026-11-%02d 14:00 UTC', $day), '2026-11-01 10:00 UTC');
            $this->planned($accountId, $organization, sprintf('2026-11-%02d 16:00 UTC', $day), '2026-11-01 10:00 UTC');
        }

        $sources = self::service(FollowUpSourceRetriever::class)->exchangesOf($accountId, $organization, new \DateTimeImmutable(self::NOW));

        $this->assertContains($sent->id()->value, array_map(static fn (HeldExchange $exchange): string => $exchange->id, $sources));
        $this->assertCount(1 + 36, $sources, 'The message sent, and the 36 left planned since');
    }

    private function noted(AccountId $accountId, OrganizationId $organization, string $at, Channel $channel = Channel::Call, Direction $direction = Direction::Outbound): Exchange
    {
        $exchange = Exchange::noted(new Gesture($accountId, new MemberId(self::newIdentity()), new \DateTimeImmutable($at)), new ExchangeId(self::newIdentity()), new ContactCorrespondent(new ContactId(self::newIdentity()), [$organization]), Noting::of(new ExchangeFacts($channel, $direction, new \DateTimeImmutable($at), $at), ExchangeStatus::Done));
        self::service(ExchangeRepository::class)->save($exchange);

        return $exchange;
    }

    private function planned(AccountId $accountId, OrganizationId $organization, string $at, string $plannedOn, bool $cancelled = false): Exchange
    {
        $holder = new MemberId(self::newIdentity());
        $exchange = Exchange::planned(new Gesture($accountId, $holder, new \DateTimeImmutable($plannedOn)), new ExchangeId(self::newIdentity()), new ContactCorrespondent(new ContactId(self::newIdentity()), [$organization]), ExchangeFacts::planned(Channel::VideoCall, new \DateTimeImmutable($at), Duration::inMinutes(30), null));

        if ($cancelled) {
            $exchange->cancel(null, $holder, new \DateTimeImmutable($plannedOn));
        }

        self::service(ExchangeRepository::class)->save($exchange);

        return $exchange;
    }
}
