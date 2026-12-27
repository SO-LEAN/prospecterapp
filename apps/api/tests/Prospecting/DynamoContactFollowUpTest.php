<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use App\Prospecting\Persistence\FollowUpKeys;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Agenda\ViewHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Application\Port\ContactFollowUpSourceRetriever;
use Prospecter\Core\Prospecting\Application\Port\ContactsWithExchangesRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\ContactFollowUp;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactStanding;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\Duration;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\Milestone;
use Prospecter\Core\Prospecting\Domain\Model\Noting;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\ProspectingStatus;
use Prospecter\Core\Prospecting\Domain\Model\Temperature;
use Prospecter\Core\Prospecting\Domain\Model\TrackedExchange;
use Prospecter\Core\Prospecting\Domain\Repository\ContactFollowUpRepository;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * A contact's follow-up, kept in its account's partition, the exchanges it is computed from, read from the contact's
 * timeline, and the contacts whose follow-ups a rebuild recomputes.
 */
class DynamoContactFollowUpTest extends ApiTestCase
{
    public function testAFollowUpIsReadAsItWasSaved(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $contact = new ContactId(self::newIdentity());
        $followUp = ContactFollowUp::of($accountId, $contact, [new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Done, new \DateTimeImmutable('2026-11-17 09:00 UTC'), Channel::Call, Direction::Outbound)]);

        self::service(ContactFollowUpRepository::class)->save($followUp);

        $this->assertEquals([$followUp], self::service(ContactFollowUpRepository::class)->ofContacts($accountId, [$contact, new ContactId(self::newIdentity())]));
    }

    public function testAFollowUpIsReadWithWhereTheContactStands(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $contact = new ContactId(self::newIdentity());
        $followUp = ContactFollowUp::of($accountId, $contact, [], ContactStanding::from(null, new \DateTimeImmutable('2026-11-17 09:00 UTC'), new MemberId(self::newIdentity()), true));

        self::service(ContactFollowUpRepository::class)->save($followUp);

        $this->assertEquals([$followUp], self::service(ContactFollowUpRepository::class)->ofContacts($accountId, [$contact]));
    }

    public function testAFollowUpIsReadWithItsProspectingStatus(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $contact = new ContactId(self::newIdentity());
        self::service(ContactFollowUpRepository::class)->save(ContactFollowUp::of($accountId, $contact, [new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Done, new \DateTimeImmutable('2026-11-17 09:00 UTC'), Channel::Call, Direction::Outbound)]));

        $this->assertSame(ProspectingStatus::InConversation, self::service(ContactFollowUpRepository::class)->ofContacts($accountId, [$contact])[0]->prospectingStatus());
    }

    public function testAFollowUpKeptBeforeItsStatusReadsNeverContactedWithItsLastExchange(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $contact = new ContactId(self::newIdentity());
        self::service(ContactFollowUpRepository::class)->save(ContactFollowUp::of($accountId, $contact, [new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Done, new \DateTimeImmutable('2026-11-17 09:00 UTC'), Channel::Call, Direction::Outbound)]));
        $item = self::tableOf('prospecting')->item(FollowUpKeys::ofContactsOf($accountId->value), FollowUpKeys::contact($contact->value)) ?? [];
        $document = Typed::document($item['followUp'] ?? null);
        unset($document['status']);
        self::tableOf('prospecting')->batch([['followUp' => $document] + $item]);

        $kept = self::service(ContactFollowUpRepository::class)->ofContacts($accountId, [$contact])[0];

        $this->assertSame(ProspectingStatus::NeverContacted, $kept->prospectingStatus());
        $this->assertEquals(new Milestone(new \DateTimeImmutable('2026-11-17 09:00 UTC'), Channel::Call), $kept->lastExchange());
    }

    public function testAFollowUpKeptBeforeItsLastConversationReadsWithoutTemperature(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $contact = new ContactId(self::newIdentity());
        self::service(ContactFollowUpRepository::class)->save(ContactFollowUp::of($accountId, $contact, [new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Done, new \DateTimeImmutable('2026-11-17 09:00 UTC'), Channel::Call, Direction::Outbound)]));
        $item = self::tableOf('prospecting')->item(FollowUpKeys::ofContactsOf($accountId->value), FollowUpKeys::contact($contact->value)) ?? [];
        $document = Typed::document($item['followUp'] ?? null);
        unset($document['lastConversation']);
        self::tableOf('prospecting')->batch([['followUp' => $document] + $item]);

        $kept = self::service(ContactFollowUpRepository::class)->ofContacts($accountId, [$contact])[0];

        $this->assertSame(Temperature::None, $kept->temperatureAsOf(new \DateTimeImmutable('2026-11-20 10:00 UTC')));
    }

    public function testAFollowUpWithoutAnExchangeHeldIsReadWithoutALastExchange(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $contact = new ContactId(self::newIdentity());
        self::service(ContactFollowUpRepository::class)->save(ContactFollowUp::of($accountId, $contact, []));

        $this->assertNull(self::service(ContactFollowUpRepository::class)->ofContacts($accountId, [$contact])[0]->lastExchange());
    }

    public function testAFollowUpSavedAgainReplacesTheFormerOne(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $contact = new ContactId(self::newIdentity());
        $recomputed = ContactFollowUp::of($accountId, $contact, []);
        self::service(ContactFollowUpRepository::class)->save(ContactFollowUp::of($accountId, $contact, [new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Missed, new \DateTimeImmutable('2026-11-17 09:00 UTC'), Channel::VideoCall, Direction::Outbound)]));

        self::service(ContactFollowUpRepository::class)->save($recomputed);

        $this->assertEquals([$recomputed], self::service(ContactFollowUpRepository::class)->ofContacts($accountId, [$contact]));
    }

    public function testAnotherAccountsFollowUpOfTheContactIsNotRead(): void
    {
        $contact = new ContactId(self::newIdentity());
        self::service(ContactFollowUpRepository::class)->save(ContactFollowUp::of(new AccountId(self::newIdentity()), $contact, []));

        $this->assertSame([], self::service(ContactFollowUpRepository::class)->ofContacts(new AccountId(self::newIdentity()), [$contact]));
    }

    public function testTheSourcesAreTheExchangesBackToTheLatestConversation(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $contact = new ContactId(self::newIdentity());
        $olderHeld = $this->noted($accountId, $contact, '2026-11-10 09:00 UTC');
        $latestHeld = $this->noted($accountId, $contact, '2026-11-17 09:00 UTC');
        $leftSince = $this->planned($accountId, $contact, '2026-11-19 09:00 UTC', '2026-11-18 09:00 UTC');
        $toCome = $this->planned($accountId, $contact, '2026-11-29 18:45 UTC', '2026-11-18 09:00 UTC');

        $sources = self::service(ContactFollowUpSourceRetriever::class)->exchangesWith($accountId, $contact);

        $this->assertEqualsCanonicalizing([$latestHeld->id()->value, $leftSince->id()->value, $toCome->id()->value], self::idsOf($sources));
        $this->assertNotContains($olderHeld->id()->value, self::idsOf($sources));
    }

    public function testTheSourcesGoBackToTheLatestConversationPastAnEmailSent(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $contact = new ContactId(self::newIdentity());
        $conversation = $this->noted($accountId, $contact, '2026-11-10 09:00 UTC');
        $emailSent = $this->noted($accountId, $contact, '2026-11-17 09:00 UTC', Channel::Email);

        $sources = self::service(ContactFollowUpSourceRetriever::class)->exchangesWith($accountId, $contact);

        $this->assertEqualsCanonicalizing([$conversation->id()->value, $emailSent->id()->value], self::idsOf($sources));
    }

    public function testWithoutAnExchangeHeldEveryExchangeIsASourceBeyondASlice(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $contact = new ContactId(self::newIdentity());

        foreach (range(2, 23) as $day) {
            $this->planned($accountId, $contact, sprintf('2026-11-%02d 14:00 UTC', $day), '2026-11-01 10:00 UTC');
        }

        $this->assertCount(22, self::service(ContactFollowUpSourceRetriever::class)->exchangesWith($accountId, $contact));
    }

    public function testEachContactExchangedWithIsNamedWithTheAccountThatExchangedWithThem(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $contact = new ContactId(self::newIdentity());
        $this->noted($accountId, $contact, '2026-11-17 09:00 UTC');

        $named = [];

        foreach (self::service(ContactsWithExchangesRetriever::class)->all() as $id => $account) {
            $named[$id] = $account;
        }

        $this->assertSame($accountId->value, $named[$contact->value] ?? null);
    }

    /**
     * @param list<HeldExchange> $exchanges
     *
     * @return list<string>
     */
    private static function idsOf(array $exchanges): array
    {
        return array_map(static fn (HeldExchange $exchange): string => $exchange->id, $exchanges);
    }

    private function noted(AccountId $accountId, ContactId $contact, string $at, Channel $channel = Channel::Call): Exchange
    {
        $exchange = Exchange::noted(new Gesture($accountId, new MemberId(self::newIdentity()), new \DateTimeImmutable($at)), new ExchangeId(self::newIdentity()), new ContactCorrespondent($contact, [new OrganizationId(self::newIdentity())]), Noting::of(new ExchangeFacts($channel, Direction::Outbound, new \DateTimeImmutable($at), $at), ExchangeStatus::Done));
        self::service(ExchangeRepository::class)->save($exchange);

        return $exchange;
    }

    private function planned(AccountId $accountId, ContactId $contact, string $at, string $plannedOn): Exchange
    {
        $exchange = Exchange::planned(new Gesture($accountId, new MemberId(self::newIdentity()), new \DateTimeImmutable($plannedOn)), new ExchangeId(self::newIdentity()), new ContactCorrespondent($contact, [new OrganizationId(self::newIdentity())]), ExchangeFacts::planned(Channel::VideoCall, new \DateTimeImmutable($at), Duration::inMinutes(30), null));
        self::service(ExchangeRepository::class)->save($exchange);

        return $exchange;
    }
}
