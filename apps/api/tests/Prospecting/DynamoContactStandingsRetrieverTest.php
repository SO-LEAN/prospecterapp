<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use Prospecter\Core\Prospecting\Application\Contact\ArrangeContacts\ContactRange;
use Prospecter\Core\Prospecting\Application\Contact\ArrangeContacts\ListedContact;
use Prospecter\Core\Prospecting\Application\Port\ContactStandingsRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactFollowUp;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactStanding;
use Prospecter\Core\Prospecting\Domain\Model\ConversationPeriod;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\Temperature;
use Prospecter\Core\Prospecting\Domain\Model\TrackedExchange;
use Prospecter\Core\Prospecting\Domain\Repository\ContactFollowUpRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * The retriever reads the contacts their account knows through the keys their follow-up's item gives, range by range,
 * in the order the core gives: the same moment of conversation puts the most recently known first, from either end.
 */
class DynamoContactStandingsRetrieverTest extends ApiTestCase
{
    private const string EARLY = '2026-03-01 09:00 UTC';
    private const string LATE = '2026-04-01 09:00 UTC';
    private const string JUNE = '2026-06-02 09:00 UTC';

    private AccountId $accountId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->accountId = new AccountId(self::newIdentity());
    }

    public function testAPeriodsContactsComeByTheirLastConversationThenTheMostRecentlyKnownFromTheColdest(): void
    {
        $known = $this->listed(self::EARLY, self::JUNE);
        $knownLater = $this->listed(self::LATE, self::JUNE);
        $july = $this->listed(self::EARLY, '2026-07-01 09:00 UTC');
        $this->listed(self::EARLY, '2026-09-01 09:00 UTC');
        $this->listed(self::EARLY);

        $this->assertSame([$knownLater, $known, $july], $this->personIdsIn(new ContactRange(ContactRange::COLDEST, Temperature::Cold, $this->summer()), null, 20));
    }

    public function testAPeriodsContactsComeByTheirLastConversationThenTheMostRecentlyKnownFromTheWarmest(): void
    {
        $known = $this->listed(self::EARLY, self::JUNE);
        $knownLater = $this->listed(self::LATE, self::JUNE);
        $july = $this->listed(self::EARLY, '2026-07-01 09:00 UTC');

        $this->assertSame([$july, $knownLater, $known], $this->personIdsIn(new ContactRange(ContactRange::WARMEST, Temperature::Cold, $this->summer()), null, 20));
    }

    public function testContactsKnownAtTheSameMomentComeTheNewestFirstFromTheColdest(): void
    {
        $older = $this->listed(self::EARLY, self::JUNE);
        $newer = $this->listed(self::EARLY, self::JUNE);

        $this->assertSame([$newer, $older], $this->personIdsIn(new ContactRange(ContactRange::COLDEST, Temperature::Cold, $this->summer()), null, 20));
    }

    public function testContactsKnownAtTheSameMomentComeTheNewestFirstFromTheWarmest(): void
    {
        $older = $this->listed(self::EARLY, self::JUNE);
        $newer = $this->listed(self::EARLY, self::JUNE);

        $this->assertSame([$newer, $older], $this->personIdsIn(new ContactRange(ContactRange::WARMEST, Temperature::Cold, $this->summer()), null, 20));
    }

    public function testAPeriodWithoutStartHoldsTheOldestConversations(): void
    {
        $march = $this->listed(self::EARLY, self::EARLY);
        $this->listed(self::EARLY, self::JUNE);

        $this->assertSame([$march], $this->personIdsIn(new ContactRange(ContactRange::COLDEST, Temperature::Cold, new ConversationPeriod(null, new \DateTimeImmutable('2026-05-01 00:00 UTC'))), null, 20));
    }

    public function testTheHotContactsComeTheMostRecentlyKnownFirstFromTheColdest(): void
    {
        $hot = $this->listed(self::EARLY, self::JUNE, hot: true);
        $hotKnownLater = $this->listed(self::LATE, hot: true);
        $this->listed(self::EARLY);

        $this->assertSame([$hotKnownLater, $hot], $this->personIdsIn(new ContactRange(ContactRange::COLDEST, Temperature::Hot), null, 20));
    }

    public function testTheHotContactsComeTheMostRecentlyKnownFirstFromTheWarmest(): void
    {
        $hot = $this->listed(self::EARLY, self::JUNE, hot: true);
        $hotKnownLater = $this->listed(self::LATE, hot: true);
        $this->listed(self::EARLY);

        $this->assertSame([$hotKnownLater, $hot], $this->personIdsIn(new ContactRange(ContactRange::WARMEST, Temperature::Hot), null, 20));
    }

    public function testTheContactsWithoutAConversationComeTheMostRecentlyKnownFirstFromTheColdest(): void
    {
        $grey = $this->listed(self::EARLY);
        $greyKnownLater = $this->listed(self::LATE);
        $this->listed(self::EARLY, hot: true);

        $this->assertSame([$greyKnownLater, $grey], $this->personIdsIn(new ContactRange(ContactRange::COLDEST, Temperature::None), null, 20));
    }

    public function testTheContactsWithoutAConversationComeTheMostRecentlyKnownFirstFromTheWarmest(): void
    {
        $grey = $this->listed(self::EARLY);
        $greyKnownLater = $this->listed(self::LATE);
        $this->listed(self::EARLY, hot: true);

        $this->assertSame([$greyKnownLater, $grey], $this->personIdsIn(new ContactRange(ContactRange::WARMEST, Temperature::None), null, 20));
    }

    public function testEveryContactTheAccountKnowsComesTheMostRecentlyKnownFirst(): void
    {
        $grey = $this->listed(self::EARLY);
        $hot = $this->listed(self::LATE, self::JUNE, hot: true);
        $talked = $this->listed('2026-05-01 09:00 UTC', self::JUNE);
        $this->forgotten();

        $this->assertSame([$talked, $hot, $grey], $this->personIdsIn(new ContactRange(ContactRange::NEWEST), null, 20));
    }

    public function testASliceStopsAtItsLimitAndTheNextStartsAfterItsLastContact(): void
    {
        $known = $this->listed(self::EARLY, self::JUNE);
        $knownLater = $this->listed(self::LATE, self::JUNE);
        $july = $this->listed(self::EARLY, '2026-07-01 09:00 UTC');
        $range = new ContactRange(ContactRange::WARMEST, Temperature::Cold, $this->summer());

        $first = self::service(ContactStandingsRetriever::class)->inRange($this->accountId, $range, null, 2);
        $next = self::service(ContactStandingsRetriever::class)->inRange($this->accountId, $range, $first[1], 2);

        $this->assertSame([$july, $knownLater], array_column($first, 'personId'));
        $this->assertSame([$known], array_column($next, 'personId'));
    }

    public function testASliceFromTheColdestStopsAtItsLimitAndTheNextStartsAfterItsLastContact(): void
    {
        $known = $this->listed(self::EARLY, self::JUNE);
        $knownLater = $this->listed(self::LATE, self::JUNE);
        $july = $this->listed(self::EARLY, '2026-07-01 09:00 UTC');
        $range = new ContactRange(ContactRange::COLDEST, Temperature::Cold, $this->summer());

        $first = self::service(ContactStandingsRetriever::class)->inRange($this->accountId, $range, null, 2);
        $next = self::service(ContactStandingsRetriever::class)->inRange($this->accountId, $range, $first[1], 2);

        $this->assertSame([$knownLater, $known], array_column($first, 'personId'));
        $this->assertSame([$july], array_column($next, 'personId'));
    }

    public function testACursorBeyondTheRangeReadsNoContact(): void
    {
        $this->listed(self::EARLY, self::JUNE);
        $october = $this->listed(self::EARLY, '2026-10-01 09:00 UTC');
        $beyond = self::service(ContactStandingsRetriever::class)->of($this->accountId, [new ContactId($october)])[0];

        $this->assertSame([], $this->personIdsIn(new ContactRange(ContactRange::COLDEST, Temperature::Cold, $this->summer()), $beyond, 20));
    }

    public function testTheContactsAskedForAreReadWithWhereTheyStand(): void
    {
        $holder = self::newIdentity();
        $held = $this->listed(self::EARLY, self::JUNE, holder: $holder);
        $forgotten = $this->forgotten();

        $this->assertEquals(
            [new ListedContact($held, new \DateTimeImmutable(self::EARLY), new \DateTimeImmutable(self::JUNE), false, $holder)],
            self::service(ContactStandingsRetriever::class)->of($this->accountId, [new ContactId($held), new ContactId($forgotten), new ContactId(self::newIdentity())]),
        );
    }

    private function summer(): ConversationPeriod
    {
        return new ConversationPeriod(new \DateTimeImmutable('2026-05-01 00:00 UTC'), new \DateTimeImmutable('2026-09-01 09:00 UTC'));
    }

    /**
     * @return list<string>
     */
    private function personIdsIn(ContactRange $range, ?ListedContact $after, int $limit): array
    {
        return array_column(self::service(ContactStandingsRetriever::class)->inRange($this->accountId, $range, $after, $limit), 'personId');
    }

    private function listed(string $knownSince, ?string $lastConversation = null, bool $hot = false, ?string $holder = null): string
    {
        $contact = self::newIdentity();
        $exchanges = null === $lastConversation ? [] : [new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Done, new \DateTimeImmutable($lastConversation), Channel::Call, Direction::Outbound)];
        $standing = ContactStanding::from(null, new \DateTimeImmutable($knownSince), null === $holder ? null : new MemberId($holder), $hot);
        self::service(ContactFollowUpRepository::class)->save(ContactFollowUp::of($this->accountId, new ContactId($contact), $exchanges, $standing));

        return $contact;
    }

    private function forgotten(): string
    {
        $contact = self::newIdentity();
        self::service(ContactFollowUpRepository::class)->save(ContactFollowUp::of($this->accountId, new ContactId($contact), []));

        return $contact;
    }
}
