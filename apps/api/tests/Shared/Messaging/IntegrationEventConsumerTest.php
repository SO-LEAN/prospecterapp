<?php

declare(strict_types=1);

namespace Tests\App\Shared\Messaging;

use App\Demo\DemoData;
use App\Shared\Messaging\EventLoop;
use App\Shared\Messaging\IntegrationEventConsumer;
use App\Shared\Messaging\IntegrationFailures;
use App\Shared\Messaging\ReactionsFailed;
use App\Shared\Messaging\UnknownSubscription;
use App\Shared\Persistence\ConditionFailed;
use App\Shared\Typed;
use Aws\Command;
use Aws\DynamoDb\Exception\DynamoDbException;
use Bref\Context\Context;
use PHPUnit\Framework\Attributes\DataProvider;
use Prospecter\Core\PersonalData\Contract\Event\ContactFactsChanged;
use Prospecter\Core\PersonalData\Contract\Event\ContactForgotten;
use Prospecter\Core\Prospecting\Contract\Event\OrganizationFactsChanged;
use Prospecter\Core\Prospecting\Domain\Event\ObservationsWritten;
use Prospecter\Core\Prospecting\Domain\Event\ProspectingStopped;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Reporting\Application\ConsultFigures\FiguresResponse;
use Prospecter\Core\Reporting\Application\Port\FiguresRetriever;
use Prospecter\Core\Reporting\Application\Port\ProjectionVersions;
use Prospecter\Core\Reporting\Application\RebuildFigures\RebuildFigures;
use Prospecter\Core\Reporting\Application\RebuildFigures\RebuildFiguresHandler;
use Prospecter\Core\Reporting\Domain\Model\Month;
use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Psr\Log\LogLevel;
use Symfony\Component\Clock\MockClock;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\DeliversThroughTheOutbox;
use Tests\App\Base\ReadsResources;
use Tests\App\Double\ConcernedOrganizations;
use Tests\App\Double\InMemoryLogger;

/**
 * The worker applies an event given by the rule of a subscription, in the shape of its input transformer, once: its
 * inbox, what its reaction writes and what it publishes in one transaction, the events published one level deeper.
 * A refusal goes to the failures without a retry, any other failure is thrown for Lambda to retry, writing nothing.
 */
class IntegrationEventConsumerTest extends ApiTestCase
{
    use DeliversThroughTheOutbox;
    use InvokesTheWorker;
    use ReadsResources;

    private const string ONE_COMMAND_PER_ORGANIZATION = 'prospecting-failing-reactions';

    private string $organization;
    private string $contact;
    private string $exchange;

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
        $this->organization = Typed::string($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME']])['id']);
        $this->contact = Typed::string($this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => 'Ada'], 'organizationIds' => [$this->organization]])['id']);
        $this->exchange = self::stringAt($this->requestJson('POST', '/api/contacts/'.$this->contact.'/exchanges', ['channel' => 'call', 'direction' => 'inbound', 'occurredAt' => '2026-10-10T09:00:00+00:00']), 'items', 0, 'id');
        $this->deliverThroughTheOutbox();
    }

    protected function tearDown(): void
    {
        $this->deliverAsTheTestsDo();
        parent::tearDown();
    }

    public function testAReactionPublishesWhatItCausesOneLevelDeeperInTheOutboxOfItsCommit(): void
    {
        $invocation = $this->invocationOf('prospecting-stop-keeping-exchanges', $this->prospectingStopped(), depth: 2);

        $this->consume($invocation);

        $items = $this->outboxOf('prospecting');
        $this->assertCount(1, $items);
        $events = Typed::documents(json_decode(Typed::string($items[0]['events']), true, flags: \JSON_THROW_ON_ERROR));
        $this->assertContains('ExchangeLeftWithoutOrganization.v1', array_column($events, 'detailType'));
        $this->assertSame([[3, self::CORRELATION]], array_values(array_unique(array_map(static fn (array $event): array => [Typed::document($event['detail'])['depth'], Typed::document($event['detail'])['correlationId']], $events), \SORT_REGULAR)));
        $published = array_filter($events, static fn (array $event): bool => 'prospecter.prospecting.internal' === $event['source']);
        $this->assertSame([$invocation['detail']['eventId']], array_values(array_unique(array_map(static fn (array $event): string => Typed::string(Typed::document($event['detail'])['causationId']), $published))));
    }

    public function testAnEventDeliveredTwiceIsAppliedOnce(): void
    {
        $invocation = $this->invocationOf('prospecting-stop-keeping-exchanges', $this->prospectingStopped());

        $this->consume($invocation);
        $this->consume($invocation);

        $this->assertCount(1, $this->outboxOf('prospecting'));
        $this->assertCount(1, $this->inboxOf('prospecting', 'prospecting-stop-keeping-exchanges'));
        $this->assertSame([], $this->failures());
    }

    public function testAReactionFromAnotherContextKeepsItsInboxInTheTableOfItsOwn(): void
    {
        $this->consume($this->invocationOf('prospecting-detach-forgotten-contact', $this->contactForgotten()));

        $this->assertCount(1, $this->inboxOf('prospecting', 'prospecting-detach-forgotten-contact'));
        $this->assertSame([], $this->inboxOf('personal_data', 'prospecting-detach-forgotten-contact'));
    }

    public function testTwoSubscriptionsToTheSameEventDoNotReplayEachOther(): void
    {
        $event = $this->contactForgotten();
        $detach = $this->invocationOf('prospecting-detach-forgotten-contact', $event);
        $keep = ['subscription' => 'prospecting-keep-exchanges-of-forgotten-contact'] + $detach;

        $this->consume($detach);
        $this->consume($keep);

        $this->assertSame([Typed::string($detach['detail']['eventId']).'#'.$this->organization], array_column($this->inboxOf('prospecting', 'prospecting-detach-forgotten-contact'), 'SK'));
        $this->assertSame([Typed::string($detach['detail']['eventId']).'#'.$this->exchange], array_column($this->inboxOf('prospecting', 'prospecting-keep-exchanges-of-forgotten-contact'), 'SK'));
    }

    public function testARefusedEventGoesToTheFailuresWithoutARetry(): void
    {
        $this->reaction()->failWith(NotPossibleInItsState::because('Refused by the reaction'));
        $invocation = $this->invocationOf('prospecting-failing-reaction', $this->observationsWritten());

        $this->consume($invocation);

        $failures = $this->failures();
        $this->assertCount(1, $failures);
        $this->assertSame($invocation, $failures[0]['requestPayload']);
        $this->assertSame(IntegrationFailures::REFUSED, Typed::document($failures[0]['requestContext'])['condition']);
        $this->assertSame('Refused by the reaction', Typed::document($failures[0]['responsePayload'])['errorMessage']);
        $this->assertSame([], $this->inboxOf('prospecting', 'prospecting-failing-reaction'));
    }

    public function testARefusalIsLoggedWithTheEventItsCorrelationAndItsReason(): void
    {
        $this->reaction()->failWith(NotPossibleInItsState::because('Refused by the reaction'));
        $invocation = $this->invocationOf('prospecting-failing-reaction', $this->observationsWritten());

        $this->consume($invocation);

        $logged = array_values(array_filter(self::service(InMemoryLogger::class)->records, static fn (array $record): bool => LogLevel::ERROR === $record['level']));
        $this->assertCount(1, $logged);
        $this->assertSame(
            ['subscription' => 'prospecting-failing-reaction', 'eventId' => $invocation['detail']['eventId'], 'correlationId' => self::CORRELATION, 'reason' => 'notPossibleInItsState', 'field' => ''],
            array_intersect_key($logged[0]['context'], array_flip(['subscription', 'eventId', 'correlationId', 'reason', 'field'])),
        );
    }

    public function testAFailureIsThrownForLambdaToRetryWritingNothingNorItsInbox(): void
    {
        $this->reaction()->failWith(new \RuntimeException('The table does not answer'));
        $invocation = $this->invocationOf('prospecting-failing-reaction', $this->observationsWritten());

        try {
            $this->consume($invocation);
            $this->fail('the failure was not thrown');
        } catch (\RuntimeException $failure) {
            $this->assertSame('The table does not answer', $failure->getMessage());
        }

        $this->assertSame([], $this->inboxOf('prospecting', 'prospecting-failing-reaction'));
        $this->assertSame([], $this->failures());
        $this->reaction()->stopFailing();
        $this->consume($invocation);
        $this->assertCount(1, $this->inboxOf('prospecting', 'prospecting-failing-reaction'));
    }

    public function testAConflictIsAppliedAgainFromTheRead(): void
    {
        $this->reaction()->failWith(self::conflict(), times: 3);
        $invocation = $this->invocationOf('prospecting-failing-reaction', $this->observationsWritten());

        $this->consume($invocation);

        $this->assertSame(4, $this->reaction()->calls);
        $this->assertCount(1, $this->inboxOf('prospecting', 'prospecting-failing-reaction'));
        $this->assertSame([], $this->failures());
    }

    public function testAConflictIsAppliedAgainAfterAWaitOfAHundredMillisecondsAtMost(): void
    {
        $this->reaction()->failWith(self::conflict(), times: 1);
        $invocation = $this->invocationOf('prospecting-failing-reaction', $this->observationsWritten());
        $before = $this->clock()->now();

        $this->consume($invocation);

        $waitedInMs = (int) $this->clock()->now()->format('Uv') - (int) $before->format('Uv');
        $this->assertGreaterThanOrEqual(1, $waitedInMs);
        $this->assertLessThanOrEqual(100, $waitedInMs);
    }

    public function testAConflictBeyondThreeRetriesIsThrownForLambdaToRetry(): void
    {
        $this->reaction()->failWith(self::conflict());
        $invocation = $this->invocationOf('prospecting-failing-reaction', $this->observationsWritten());

        try {
            $this->consume($invocation);
            $this->fail('the conflict was not thrown');
        } catch (ConditionFailed) {
            $this->assertSame(4, $this->reaction()->calls);
        }

        $this->assertSame([], $this->inboxOf('prospecting', 'prospecting-failing-reaction'));
        $this->assertSame([], $this->failures());
    }

    public function testASubscriptionReactsToEachEventByTheCommandItsPolicyReturnsForIt(): void
    {
        $this->rebuildTheFigures();
        $before = $this->figures();
        $organization = new OrganizationFactsChanged(DemoData::SOLEAN_IT, self::newIdentity(), 1, true, true, [], null, null, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $contact = new ContactFactsChanged(DemoData::SOLEAN_IT, self::newIdentity(), 1, true, false, false, false, false, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));

        $this->consume($this->invocationOf('reporting-figures', $organization));
        $this->consume($this->invocationOf('reporting-figures', $contact));

        $after = $this->figures();
        $this->assertSame([$before->activeOrganizations + 1, $before->locatedOrganizations + 1, $before->contacts + 1], [$after->activeOrganizations, $after->locatedOrganizations, $after->contacts]);
        $this->assertSame([], $this->failures());
    }

    public function testAnEventASubscriptionDoesNotListenToIsRefused(): void
    {
        $invocation = ['subscription' => 'reporting-figures'] + $this->invocationOf('prospecting-failing-reaction', $this->observationsWritten());

        $this->consume($invocation);

        $this->assertSame([UnknownSubscription::class], array_column(array_column($this->failures(), 'responsePayload'), 'errorType'));
    }

    public function testAnEventDeeperThanTheMaximumIsRefused(): void
    {
        $invocation = $this->invocationOf('prospecting-failing-reaction', $this->observationsWritten(), depth: EventLoop::MAX_EVENT_DEPTH + 1);

        $this->consume($invocation);

        $this->assertSame([EventLoop::class], array_column(array_column($this->failures(), 'responsePayload'), 'errorType'));
        $this->assertSame([], $this->inboxOf('prospecting', 'prospecting-failing-reaction'));
    }

    public function testEachCommandOfAPolicyIsAppliedInItsOwnTransactionWithItsInboxItemKeyedByTheEventAndItsAggregate(): void
    {
        [$first, $second] = $this->concernedOrganizations(2);
        $invocation = $this->invocationOf(self::ONE_COMMAND_PER_ORGANIZATION, $this->observationsWritten());

        $this->consume($invocation);

        $this->assertSame([$first => 1, $second => 1], $this->reaction()->callsFor);
        $this->assertSame($this->keysOf($invocation, $first, $second), $this->inboxKeysOf(self::ONE_COMMAND_PER_ORGANIZATION));
        $this->assertSame([], $this->failures());
    }

    public function testAnEventDeliveredAgainSkipsEachCommandItsInboxKept(): void
    {
        [$first, $second] = $this->concernedOrganizations(2);
        $invocation = $this->invocationOf(self::ONE_COMMAND_PER_ORGANIZATION, $this->observationsWritten());

        $this->consume($invocation);
        $this->consume($invocation);

        $this->assertSame($this->keysOf($invocation, $first, $second), $this->skippedKeys());
        $this->assertCount(2, $this->inboxKeysOf(self::ONE_COMMAND_PER_ORGANIZATION));
        $this->assertSame([], $this->failures());
    }

    public function testACommandThatFailsLetsTheOthersRunThenIsThrownAndOnlyItRunsAgain(): void
    {
        [$first, $second] = $this->concernedOrganizations(2);
        $this->reaction()->failFor($first, new \RuntimeException('The table does not answer'), times: 1);
        $invocation = $this->invocationOf(self::ONE_COMMAND_PER_ORGANIZATION, $this->observationsWritten());

        $this->assertThrown('The table does not answer', $invocation);
        $this->assertSame($this->keysOf($invocation, $second), $this->inboxKeysOf(self::ONE_COMMAND_PER_ORGANIZATION));
        $this->assertSame([], $this->failures());

        $this->consume($invocation);

        $this->assertSame($this->keysOf($invocation, $second), $this->skippedKeys());
        $this->assertSame($this->keysOf($invocation, $first, $second), $this->inboxKeysOf(self::ONE_COMMAND_PER_ORGANIZATION));
    }

    public function testAConflictOnOneAggregateAppliesItsCommandAgainFromItsReads(): void
    {
        [$first, $second] = $this->concernedOrganizations(2);
        $this->reaction()->failFor($first, self::conflict(), times: 3);
        $invocation = $this->invocationOf(self::ONE_COMMAND_PER_ORGANIZATION, $this->observationsWritten());

        $this->consume($invocation);

        $this->assertSame([$first => 4, $second => 1], $this->reaction()->callsFor);
        $this->assertSame($this->keysOf($invocation, $first, $second), $this->inboxKeysOf(self::ONE_COMMAND_PER_ORGANIZATION));
        $this->assertSame([], $this->failures());
    }

    public function testARefusedCommandLetsTheOthersRunAndGoesToTheFailuresWhereARedriveSkipsWhatWasApplied(): void
    {
        [$first, $second] = $this->concernedOrganizations(2);
        $this->reaction()->failFor($first, NotPossibleInItsState::because('Refused by the reaction'));
        $invocation = $this->invocationOf(self::ONE_COMMAND_PER_ORGANIZATION, $this->observationsWritten());

        $this->consume($invocation);

        $this->assertSame([$invocation], array_column($this->failures(), 'requestPayload'));
        $this->assertSame($this->keysOf($invocation, $second), $this->inboxKeysOf(self::ONE_COMMAND_PER_ORGANIZATION));
        $this->reaction()->stopFailing();
        $this->consume($invocation);
        $this->assertSame($this->keysOf($invocation, $second), $this->skippedKeys());
        $this->assertSame($this->keysOf($invocation, $first, $second), $this->inboxKeysOf(self::ONE_COMMAND_PER_ORGANIZATION));
    }

    public function testSeveralFailuresAreThrownTogetherWhenOneOfThemMayPass(): void
    {
        [$first, $second] = $this->concernedOrganizations(2);
        $this->reaction()->failFor($first, new \RuntimeException('The table does not answer'));
        $this->reaction()->failFor($second, NotPossibleInItsState::because('Refused by the reaction'));
        $invocation = $this->invocationOf(self::ONE_COMMAND_PER_ORGANIZATION, $this->observationsWritten());

        try {
            $this->consume($invocation);
            $this->fail('the failures were not thrown');
        } catch (ReactionsFailed $failed) {
            $this->assertSame(['The table does not answer', 'Refused by the reaction'], array_map(static fn (\Throwable $failure): string => $failure->getMessage(), $failed->failures));
        }

        $this->assertSame([], $this->failures());
        $this->assertSame([], $this->inboxKeysOf(self::ONE_COMMAND_PER_ORGANIZATION));
    }

    public function testSeveralRefusalsGoToTheFailuresTogether(): void
    {
        [$first, $second] = $this->concernedOrganizations(2);
        $this->reaction()->failFor($first, NotPossibleInItsState::because('Refused for the first'));
        $this->reaction()->failFor($second, NotPossibleInItsState::because('Refused for the second'));
        $invocation = $this->invocationOf(self::ONE_COMMAND_PER_ORGANIZATION, $this->observationsWritten());

        $this->consume($invocation);

        $failures = $this->failures();
        $this->assertSame([$invocation], array_column($failures, 'requestPayload'));
        $this->assertSame(IntegrationFailures::REFUSED, Typed::document($failures[0]['requestContext'])['condition']);
        $this->assertSame(ReactionsFailed::class, Typed::document($failures[0]['responsePayload'])['errorType']);
        $this->assertSame('Refused for the first / Refused for the second', Typed::document($failures[0]['responsePayload'])['errorMessage']);
    }

    public function testAPolicyThatCannotReadWritesNothingAndIsThrownForLambdaToRetryTheWholeEvent(): void
    {
        $this->concernedOrganizations(2);
        self::service(ConcernedOrganizations::class)->failReadingWith(new \RuntimeException('The index does not answer'));
        $invocation = $this->invocationOf(self::ONE_COMMAND_PER_ORGANIZATION, $this->observationsWritten());

        $this->assertThrown('The index does not answer', $invocation);
        $this->assertSame(0, $this->reaction()->calls);
        $this->assertSame([], $this->inboxKeysOf(self::ONE_COMMAND_PER_ORGANIZATION));
        $this->assertSame([], $this->failures());
    }

    public function testARetryReadsTheAggregatesAgainAndHandlesThoseThatMatchedSince(): void
    {
        [$first, $second, $third] = $this->concernedOrganizations(3);
        self::service(ConcernedOrganizations::class)->are([$first, $second]);
        $this->reaction()->failFor($first, new \RuntimeException('The table does not answer'), times: 1);
        $invocation = $this->invocationOf(self::ONE_COMMAND_PER_ORGANIZATION, $this->observationsWritten());
        $this->assertThrown('The table does not answer', $invocation);

        self::service(ConcernedOrganizations::class)->are([$second, $third]);
        $this->consume($invocation);

        $this->assertSame(1, $this->reaction()->callsFor[$first]);
        $this->assertSame($this->keysOf($invocation, $second), $this->skippedKeys());
        $this->assertSame($this->keysOf($invocation, $second, $third), $this->inboxKeysOf(self::ONE_COMMAND_PER_ORGANIZATION));
    }

    public function testAnAggregatesInboxItemOutlivesTheFailureQueue(): void
    {
        $this->concernedOrganizations(1);

        $this->consume($this->invocationOf(self::ONE_COMMAND_PER_ORGANIZATION, $this->observationsWritten()));

        $item = $this->inboxOf('prospecting', self::ONE_COMMAND_PER_ORGANIZATION)[0];
        $this->assertSame(15 * 86400, Typed::int($item['expiresAt']) - new \DateTimeImmutable(Typed::string($item['receivedAt']))->getTimestamp());
    }

    /**
     * @param array<string, mixed> $invocation
     */
    #[DataProvider('unreadable')]
    public function testWhatTheWorkerCannotReadIsRefused(array $invocation): void
    {
        $this->consume($invocation);

        $this->assertSame([$invocation], array_column($this->failures(), 'requestPayload'));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function unreadable(): iterable
    {
        $detail = ['eventId' => self::CAUSE, 'occurredAt' => '2026-10-15T09:00:00.000000Z', 'correlationId' => self::CORRELATION, 'causationId' => null, 'depth' => 0, 'payload' => []];

        yield 'an unknown subscription' => [['subscription' => 'prospecting-unknown', 'source' => 'prospecter.prospecting.internal', 'detailType' => 'ObservationsWritten.v1', 'detail' => $detail]];
        yield 'an unknown version' => [['subscription' => 'prospecting-failing-reaction', 'source' => 'prospecter.prospecting.internal', 'detailType' => 'ObservationsWritten.v9', 'detail' => $detail]];
        yield 'a detail missing' => [['subscription' => 'prospecting-failing-reaction', 'source' => 'prospecter.prospecting.internal', 'detailType' => 'ObservationsWritten.v1']];
        yield 'a depth that is no integer' => [['subscription' => 'prospecting-failing-reaction', 'source' => 'prospecter.prospecting.internal', 'detailType' => 'ObservationsWritten.v1', 'detail' => [...$detail, 'depth' => '0']]];
    }

    /**
     * @param array<string, mixed> $invocation
     */
    private function consume(array $invocation): void
    {
        self::service(IntegrationEventConsumer::class)->handle($invocation, Context::fake());
    }

    /**
     * A transaction cancelled by a condition carrying no refusal, or by another transaction on its items.
     */
    private static function conflict(): ConditionFailed
    {
        return ConditionFailed::in(new DynamoDbException('Transaction cancelled', new Command('TransactWriteItems'), ['code' => 'TransactionCanceledException', 'body' => ['CancellationReasons' => [['Code' => 'TransactionConflict']]]]));
    }

    private function clock(): MockClock
    {
        return self::service(MockClock::class, 'clock');
    }

    private function rebuildTheFigures(): void
    {
        self::service(RebuildFiguresHandler::class)(new RebuildFigures());
    }

    private function figures(): FiguresResponse
    {
        $versions = self::service(ProjectionVersions::class);

        return self::service(FiguresRetriever::class)->of((int) $versions->active(), new AccountId(DemoData::SOLEAN_IT), Month::of(new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)));
    }

    private function prospectingStopped(): ProspectingStopped
    {
        return new ProspectingStopped(new AccountId(DemoData::SOLEAN_IT), new MemberId(DemoData::PROSPECTOR), new OrganizationId($this->organization), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
    }

    private function observationsWritten(): ObservationsWritten
    {
        return new ObservationsWritten(new AccountId(DemoData::SOLEAN_IT), new MemberId(DemoData::PROSPECTOR), new OrganizationId($this->organization), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
    }

    /**
     * Sets as many organizations as the policy of `prospecting-failing-reactions` reads.
     *
     * @return list<string> their ids, sorted as the inbox keys them
     */
    private function concernedOrganizations(int $count): array
    {
        $ids = array_map(self::newIdentity(...), range(1, $count));
        sort($ids);
        self::service(ConcernedOrganizations::class)->are($ids);

        return $ids;
    }

    /**
     * @param array<string, mixed> $invocation
     *
     * @return list<string>
     */
    private function keysOf(array $invocation, string ...$organizationIds): array
    {
        return array_map(static fn (string $organizationId): string => Typed::string(Typed::document($invocation['detail'])['eventId']).'#'.$organizationId, array_values($organizationIds));
    }

    /**
     * @return list<string>
     */
    private function inboxKeysOf(string $subscription): array
    {
        $keys = Typed::strings(array_column($this->inboxOf('prospecting', $subscription), 'SK'));
        sort($keys);

        return $keys;
    }

    /**
     * The inbox keys of the commands the worker skipped, since the inbox kept them already.
     *
     * @return list<string>
     */
    private function skippedKeys(): array
    {
        $skipped = array_filter(self::service(InMemoryLogger::class)->records, static fn (array $record): bool => LogLevel::INFO === $record['level'] && str_starts_with(Typed::string($record['message']), 'Event delivered again'));
        $keys = array_map(static fn (array $record): string => preg_match('/applied the event (\S+) already/', Typed::string($record['context']['message']), $key) ? $key[1] : '', $skipped);
        sort($keys);

        return $keys;
    }

    /**
     * @param array<string, mixed> $invocation
     */
    private function assertThrown(string $message, array $invocation): void
    {
        try {
            $this->consume($invocation);
            $this->fail('the failure was not thrown');
        } catch (\RuntimeException $failure) {
            $this->assertSame($message, $failure->getMessage());
        }
    }

    private function contactForgotten(): ContactForgotten
    {
        return new ContactForgotten(DemoData::SOLEAN_IT, DemoData::PROSPECTOR, $this->contact, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
    }
}
