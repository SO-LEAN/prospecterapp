<?php

declare(strict_types=1);

namespace Tests\App\Shared\Messaging;

use App\Shared\DependencyInjection\SubscriptionsPass;
use App\Shared\Messaging\CommandToSend;
use App\Shared\Messaging\Reaction;
use App\Shared\Messaging\Subscriptions;
use App\Shared\Messaging\TransportedEvent;
use App\Shared\Typed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;

/**
 * The subscriptions of `config/subscriptions.json` as the delivery `sync` reads them, as the rules of the bus pass the
 * events to the worker: a subscription naming the payloads it listens to (`payload`, a pattern of EventBridge on the
 * payload of the detail) reacts to those only (ADR 0127). The push into Google listens to the facts of the exchanges
 * planned, cancelled or erased; a recipient of a campaign is processed by the facts of an exchange done or missed
 * (ADR 0145), and to handle again by those of an exchange erased (ADR 0152). Sales keeps every fact of an exchange
 * (ADR 0217).
 */
class SubscriptionsTest extends TestCase
{
    private const string PUSH = 'connectors-push-exchange';
    private const string FIGURES = 'reporting-figures';
    private const string PROCESS = 'campaigns-process-recipient';
    private const string REOPEN = 'campaigns-reopen-recipient';
    private const string FORGET_APPOINTMENT = 'booking-forget-appointment-of-erased-exchange';
    private const string LINK = 'sales-link-exchange-to-its-only-open-opportunity';
    private const string UNLINK = 'sales-unlink-erased-exchange';
    private const string KEEP = 'sales-keep-exchange-fact';

    /**
     * @param array<string, mixed> $payload
     * @param list<string>         $reacting
     */
    #[DataProvider('factsOfExchanges')]
    public function testAFactOfAnExchangeReachesThePushOnlyWhenThePushNeedsIt(array $payload, array $reacting): void
    {
        $this->assertSame($reacting, $this->subscriptionsReactingTo('prospecter.prospecting', 'ExchangeFactsChanged.v4', $payload));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, list<string>}>
     */
    public static function factsOfExchanges(): iterable
    {
        yield 'planned, or moved' => [self::fact(present: true, status: 'planned'), [self::FIGURES, self::PUSH, self::KEEP]];
        yield 'cancelled' => [self::fact(present: true, status: 'cancelled'), [self::FIGURES, self::PUSH, self::KEEP]];
        yield 'erased' => [self::fact(present: false, status: null), [self::FIGURES, self::PUSH, self::REOPEN, self::UNLINK, self::KEEP, self::FORGET_APPOINTMENT]];
        yield 'done, or noted once it happened' => [self::fact(present: true, status: 'done'), [self::FIGURES, self::PROCESS, self::KEEP]];
        yield 'missed' => [self::fact(present: true, status: 'missed'), [self::FIGURES, self::PROCESS, self::KEEP]];
        yield 'logged, at its first revision' => [self::fact(present: true, status: 'done', revision: 1), [self::FIGURES, self::PROCESS, self::LINK, self::KEEP]];
        yield 'planned, at its first revision' => [self::fact(present: true, status: 'planned', revision: 1), [self::FIGURES, self::PUSH, self::LINK, self::KEEP]];
    }

    public function testAContactForgottenReachesTheEventsNamingThem(): void
    {
        $this->assertContains('connectors-unname-forgotten-contact', $this->subscriptionsReactingTo('prospecter.personal-data', 'ContactForgotten.v1', ['accountId' => 'an-account', 'memberId' => 'a-member', 'personId' => 'a-person', 'occurredAt' => '2026-11-16T09:00:00.000000Z']));
    }

    public function testTheErasureOfAnUnattachedContactReachesPersonalData(): void
    {
        $this->assertSame(['personal-data-forget-contact-left-unattached'], $this->subscriptionsReactingTo('prospecter.prospecting', 'UnattachedContactErased.v1', ['accountId' => 'an-account', 'memberId' => 'a-member', 'personId' => 'a-person', 'occurredAt' => '2026-11-16T09:00:00.000000Z']));
    }

    public function testTheErasureOfAnUnattachedContactReachesTheErasureOfItsExchanges(): void
    {
        $this->assertSame(['prospecting-track-contact-follow-up', 'prospecting-erase-exchanges-of-contact-left-unattached'], $this->subscriptionsReactingTo('prospecter.prospecting.internal', 'UnattachedContactErased.v1', ['accountId' => 'an-account', 'by' => 'a-member', 'contact' => 'a-contact', 'occurredAt' => '2026-11-16T09:00:00.000000Z']));
    }

    #[DataProvider('changesToAFollowUp')]
    public function testEachChangeToAnOrganizationsFollowUpReachesItsRecompute(string $detailType): void
    {
        $this->assertContains('prospecting-track-follow-up', $this->subscriptionsReactingTo('prospecter.prospecting.internal', $detailType, []));
    }

    /**
     * The events the follow-up's policy takes, as published now, and the erasures as published before they named the
     * organizations that kept them.
     *
     * @return iterable<string, array{string}>
     */
    public static function changesToAFollowUp(): iterable
    {
        foreach (['ProspectingStarted.v2', 'ProspectingStopped.v1', 'ExchangeNoted.v1', 'ExchangePlanned.v1', 'ExchangeMarkedDone.v1', 'ExchangeMarkedMissed.v1', 'ExchangeCancelled.v1', 'ExchangeMoved.v1', 'ExchangeCorrected.v1', 'ExchangeKeptFor.v1', 'ExchangeNoLongerKeptFor.v1', 'ExchangeErased.v3', 'ExchangeErased.v4', 'ToDoNoted.v1', 'ToDoRevised.v1', 'ToDoTickedOff.v1', 'ToDoUnticked.v1', 'ToDoKeptFor.v1', 'ToDoNoLongerKeptFor.v1', 'ToDoErased.v1', 'ToDoErased.v2'] as $detailType) {
            yield $detailType => [$detailType];
        }
    }

    public function testTheErasureOfAContactLeftUnattachedPublishedUnderItsFormerNameReachesPersonalData(): void
    {
        $this->assertSame(['personal-data-forget-contact-left-unattached'], $this->subscriptionsReactingTo('prospecter.prospecting', 'ContactLeftUnattached.v1', ['accountId' => 'an-account', 'memberId' => 'a-member', 'personId' => 'a-person', 'occurredAt' => '2026-11-16T09:00:00.000000Z']));
    }

    public function testTheErasureOfAContactLeftUnattachedRecordedUnderItsFormerNameReachesTheErasureOfItsExchanges(): void
    {
        $this->assertSame(['prospecting-erase-exchanges-of-contact-left-unattached'], $this->subscriptionsReactingTo('prospecter.prospecting.internal', 'ContactLeftUnattached.v1', ['accountId' => 'an-account', 'by' => 'a-member', 'contact' => 'a-contact', 'occurredAt' => '2026-11-16T09:00:00.000000Z']));
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return list<string> the subscriptions reacting to the event, in the order of the file
     */
    private function subscriptionsReactingTo(string $source, string $detailType, array $payload): array
    {
        $declared = SubscriptionsPass::listedIn(dirname(__DIR__, 3).SubscriptionsPass::FILE);
        $reactions = [];

        foreach ($declared as $name => $subscription) {
            foreach ($subscription['events'] as $event) {
                $reactions[Subscriptions::reactionKey($name, $event)] = static fn (): Reaction => self::reactionNamed($name);
            }
        }

        $reacting = new Subscriptions(new ServiceLocator($reactions), $declared)->reactingTo(new TransportedEvent($source, $detailType, 'an-event', '2026-11-16T09:00:00.000000Z', 'a-correlation', null, 0, $payload));

        return array_map(static fn (Reaction $reaction): string => property_exists($reaction, 'name') ? Typed::string($reaction->name) : '', $reacting);
    }

    /**
     * A reaction known by the name of its subscription.
     */
    private static function reactionNamed(string $name): Reaction
    {
        return new readonly class($name) implements Reaction {
            public function __construct(public string $name)
            {
            }

            public function commandsFor(object $event): array
            {
                return [];
            }

            public function send(CommandToSend $command): void
            {
            }
        };
    }

    /**
     * @return array<string, mixed>
     */
    private static function fact(bool $present, ?string $status, int $revision = 2): array
    {
        return ['accountId' => 'an-account', 'exchangeId' => 'an-exchange', 'revision' => $revision, 'present' => $present, 'status' => $status, 'notedAt' => null, 'occurredAt' => '2026-11-16T09:00:00.000000Z'];
    }
}
