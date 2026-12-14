<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\OpportunityId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\ProspectingStatus;
use Prospecter\Core\Prospecting\Domain\Model\TrackedExchange;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Tests\Core\Double\StateOf;

final class ProspectingStatusTest extends TestCase
{
    private const string ACCOUNT = '0193a000-0000-7000-8000-000000000001';
    private const string ORGANIZATION = '0193a000-0000-7000-8000-000000000002';
    private const string OPPORTUNITY = '0193a000-0000-7000-8000-000000000003';
    private const string AT = '2026-11-17 14:00';

    public function testWithoutAnExchangeItWasNeverContacted(): void
    {
        $this->assertSame(ProspectingStatus::NeverContacted, $this->followUpOf([])->prospectingStatus());
    }

    /**
     * @return iterable<string, array{ExchangeStatus, Channel, Direction}>
     */
    public static function exchangesWithoutAnAnswer(): iterable
    {
        yield 'a LinkedIn message sent' => [ExchangeStatus::Done, Channel::LinkedIn, Direction::Outbound];
        yield 'an e-mail sent' => [ExchangeStatus::Done, Channel::Email, Direction::Outbound];
        yield 'a missed call' => [ExchangeStatus::Missed, Channel::Call, Direction::Outbound];
        yield 'a call received and missed' => [ExchangeStatus::Missed, Channel::Call, Direction::Inbound];
        yield 'a video call planned' => [ExchangeStatus::Planned, Channel::VideoCall, Direction::Outbound];
        yield 'a video call cancelled' => [ExchangeStatus::Cancelled, Channel::VideoCall, Direction::Outbound];
    }

    #[DataProvider('exchangesWithoutAnAnswer')]
    public function testAnExchangeWithoutAnAnswerMakesItContacted(ExchangeStatus $status, Channel $channel, Direction $direction): void
    {
        $this->assertSame(ProspectingStatus::Contacted, $this->followUpOf([self::exchange($status, $channel, $direction)])->prospectingStatus());
    }

    /**
     * @return iterable<string, array{Channel, Direction}>
     */
    public static function conversations(): iterable
    {
        yield 'an e-mail received' => [Channel::Email, Direction::Inbound];
        yield 'a LinkedIn message received' => [Channel::LinkedIn, Direction::Inbound];
        yield 'a call made' => [Channel::Call, Direction::Outbound];
        yield 'a call received' => [Channel::Call, Direction::Inbound];
        yield 'a meeting held' => [Channel::Meeting, Direction::Outbound];
        yield 'a video call held' => [Channel::VideoCall, Direction::Outbound];
    }

    #[DataProvider('conversations')]
    public function testAnExchangeDoneThatIsReceivedOrSpokenPutsItInConversation(Channel $channel, Direction $direction): void
    {
        $this->assertSame(ProspectingStatus::InConversation, $this->followUpOf([self::exchange(ExchangeStatus::Done, $channel, $direction)])->prospectingStatus());
    }

    public function testAConversationLongAgoKeepsItInConversationAfterAMessageSentSince(): void
    {
        $followUp = $this->followUpOf([
            self::exchange(ExchangeStatus::Done, Channel::Email, Direction::Inbound, '2026-05-17 14:00'),
            self::exchange(ExchangeStatus::Done, Channel::Email, Direction::Outbound, '2026-11-17 14:00'),
        ]);

        $this->assertSame(ProspectingStatus::InConversation, $followUp->prospectingStatus());
    }

    public function testAWonOpportunityMakesItAClientEvenWithoutAnExchange(): void
    {
        $followUp = $this->followUpOf([])->wonThrough([new OpportunityId(self::OPPORTUNITY)]);

        $this->assertSame(ProspectingStatus::Client, $followUp->prospectingStatus());
    }

    public function testAnOpportunityWonMakesItAClient(): void
    {
        $this->assertSame(ProspectingStatus::Client, $this->followUpOf([])->winning(self::opportunity('A'))->prospectingStatus());
    }

    public function testErasingOneWonOpportunityKeepsItAClientThroughTheOthers(): void
    {
        $followUp = $this->followUpOf([])->winning(self::opportunity('A'))->winning(self::opportunity('B'))->erasing(self::opportunity('B'));

        $this->assertSame(ProspectingStatus::Client, $followUp->prospectingStatus());
        $this->assertEquals([self::opportunity('A')], StateOf::the($followUp)->value('wonOpportunities'), 'a list, by position');
    }

    public function testErasingTheFirstWonOpportunityLeavesTheOthersAsAList(): void
    {
        $followUp = $this->followUpOf([])->winning(self::opportunity('A'))->winning(self::opportunity('B'))->erasing(self::opportunity('A'));

        $this->assertEquals([self::opportunity('B')], StateOf::the($followUp)->value('wonOpportunities'));
    }

    public function testAWinDeliveredAfterItsErasureChangesNothing(): void
    {
        $followUp = $this->followUpOf([])->erasing(self::opportunity('A'))->winning(self::opportunity('A'));

        $this->assertSame(ProspectingStatus::NeverContacted, $followUp->prospectingStatus());
    }

    public function testEveryErasedOpportunityStaysErased(): void
    {
        $followUp = $this->followUpOf([])->erasing(self::opportunity('A'))->erasing(self::opportunity('B'))->winning(self::opportunity('A'))->winning(self::opportunity('B'));

        $this->assertSame(ProspectingStatus::NeverContacted, $followUp->prospectingStatus());
        $this->assertEquals([self::opportunity('A'), self::opportunity('B')], StateOf::the($followUp)->value('erasedOpportunities'));
    }

    public function testTheOpportunitiesWonExceptTheErasedOnesAreAList(): void
    {
        $followUp = $this->followUpOf([])->erasing(self::opportunity('A'))->wonThrough([self::opportunity('A'), self::opportunity('B')]);

        $this->assertEquals([self::opportunity('B')], StateOf::the($followUp)->value('wonOpportunities'));
    }

    private static function opportunity(string $name): OpportunityId
    {
        return new OpportunityId('0193a000-0000-7000-8000-00000000010'.('A' === $name ? '1' : '2'));
    }

    private static function exchange(ExchangeStatus $status, Channel $channel, Direction $direction, string $at = self::AT): TrackedExchange
    {
        return new TrackedExchange(new ExchangeId('0193a000-0000-7000-8000-'.substr(md5($at.$status->value.$channel->value.$direction->value), 0, 12)), $status, new \DateTimeImmutable($at), $channel, $direction);
    }

    /**
     * @param list<TrackedExchange> $exchanges
     */
    private function followUpOf(array $exchanges): FollowUp
    {
        return FollowUp::of(new AccountId(self::ACCOUNT), new OrganizationId(self::ORGANIZATION), $exchanges, []);
    }
}
