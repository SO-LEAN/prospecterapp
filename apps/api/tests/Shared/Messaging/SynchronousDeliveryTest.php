<?php

declare(strict_types=1);

namespace Tests\App\Shared\Messaging;

use App\Shared\Identities;
use App\Shared\Messaging\Causation;
use App\Shared\Messaging\CommandToSend;
use App\Shared\Messaging\CommitOutbox;
use App\Shared\Messaging\ConflictRetries;
use App\Shared\Messaging\Delivery;
use App\Shared\Messaging\DomainEventTypes;
use App\Shared\Messaging\EventCodec;
use App\Shared\Messaging\EventLoop;
use App\Shared\Messaging\IntegrationEventTypes;
use App\Shared\Messaging\Payloads;
use App\Shared\Messaging\Reaction;
use App\Shared\Messaging\RoutingEvents;
use App\Shared\Messaging\Subscriptions;
use App\Shared\Messaging\SynchronousDelivery;
use App\Shared\Messaging\TransportedEvent;
use App\Shared\Persistence\DynamoUnitOfWork;
use Aws\DynamoDb\DynamoDbClient;
use Aws\DynamoDb\Marshaler;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\PersonalData\Contract\Event\ContactCollected;
use Prospecter\Core\PersonalData\Contract\Event\ContactForgotten;
use Prospecter\Core\Prospecting\Contract\Event\ContactsLeftWithoutOrganization;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Psr\Log\LogLevel;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\TypeInfo\TypeResolver\TypeResolver;
use Tests\App\Double\InMemoryLogger;

/**
 * The reactions of the subscriptions are called once the command is written, here at once since no unit is open, each
 * event encoded then decoded as on the bus. An event published by a reaction carries the cause it reacted to, one level
 * deeper. A loop stops beyond MAX_EVENT_DEPTH, and its failure is logged.
 */
class SynchronousDeliveryTest extends TestCase
{
    private const string AT = '2026-10-15 09:00 UTC';

    private const string ID = '0199f1d2-6a3b-7c4d-8e5f-0123456789ab';

    private Causation $causation;
    private Recording $delivered;
    /** @var array<string, Reaction> */
    private array $reactions = [];

    private InMemoryLogger $logger;

    protected function setUp(): void
    {
        $this->causation = new Causation(new Identities());
        $this->logger = new InMemoryLogger();
    }

    public function testTwoReactionsAnsweringEachOtherStopBeyondTheMaximumDepthAndTheLoopIsLogged(): void
    {
        $events = $this->events([
            'prospecting-answer-collected' => ['prospecter.personal-data', 'ContactCollected.v1'],
            'prospecting-answer-forgotten' => ['prospecter.personal-data', 'ContactForgotten.v1'],
        ]);
        $this->reactions['prospecting-answer-collected'] = new Publishing($events, $this->forgotten(...));
        $this->reactions['prospecting-answer-forgotten'] = new Publishing($events, $this->collected(...));

        $this->causation->withinACommand(fn () => $events->publish($this->collected()));

        $this->assertSame(EventLoop::MAX_EVENT_DEPTH + 1, array_last($this->delivered->events)?->depth);
        [$logged] = $this->logger->records;
        $this->assertSame(LogLevel::ERROR, $logged['level']);
        $this->assertInstanceOf(EventLoop::class, $logged['context']['exception']);
    }

    public function testAnEventPublishedByAReactionInheritsItsCause(): void
    {
        $events = $this->events([
            'prospecting-answer-collected' => ['prospecter.personal-data', 'ContactCollected.v1'],
            'prospecting-answer-forgotten' => ['prospecter.personal-data', 'ContactForgotten.v1'],
        ]);
        $this->reactions['prospecting-answer-collected'] = new Publishing($events, $this->forgotten(...));
        $this->reactions['prospecting-answer-forgotten'] = new Publishing($events, $this->leftWithoutOrganization(...));

        $this->causation->withinACommand(fn () => $events->publish($this->collected()));

        [$command, $ofDepthOne, $ofDepthTwo] = $this->delivered->events;
        $this->assertSame([0, 1, 2], [$command->depth, $ofDepthOne->depth, $ofDepthTwo->depth]);
        $this->assertNull($command->causationId);
        $this->assertSame($ofDepthOne->eventId, $ofDepthTwo->causationId);
        $this->assertSame($command->correlationId, $ofDepthTwo->correlationId);
    }

    public function testTheEventsOfOneCommandShareItsCorrelation(): void
    {
        $events = $this->events([]);

        $this->causation->withinACommand(fn () => $events->publish($this->collected(), $this->forgotten()));
        $this->causation->withinACommand(fn () => $events->publish($this->collected()));

        [$first, $second, $ofAnotherCommand] = $this->delivered->events;
        $this->assertSame($first->correlationId, $second->correlationId);
        $this->assertNotSame($first->correlationId, $ofAnotherCommand->correlationId);
        $this->assertSame([0, 0, 0], [$first->depth, $second->depth, $ofAnotherCommand->depth]);
    }

    /**
     * @param array<string, array{string, string}> $subscriptions the source and the detail-type, by name
     */
    private function events(array $subscriptions): Events
    {
        $codec = new EventCodec(new DomainEventTypes(), new IntegrationEventTypes(), new Payloads(TypeResolver::create()), new Identities());
        $reactions = [];

        foreach ($subscriptions as $name => [, $detailType]) {
            $reactions[Subscriptions::reactionKey($name, $detailType)] = fn (): Reaction => $this->reactions[$name];
        }

        $locator = new ServiceLocator($reactions);
        $declared = array_map(static fn (array $subscription): array => ['context' => 'prospecting', 'sources' => [$subscription[0]], 'events' => [$subscription[1]], 'inbox' => true], $subscriptions);
        $this->delivered = new Recording(new SynchronousDelivery(new Subscriptions($locator, $declared), $codec, $this->causation, self::unitOfWork(), new ConflictRetries(new MockClock(self::AT)), $this->logger));

        return new RoutingEvents(new MessageBus(), $this->delivered, $codec, $this->causation);
    }

    /**
     * A unit of work that the reactions here never write through.
     */
    private static function unitOfWork(): DynamoUnitOfWork
    {
        return new DynamoUnitOfWork(new DynamoDbClient(['region' => 'eu-west-3', 'credentials' => false]), new CommitOutbox([], new Marshaler(), new Identities(), new MockClock(self::AT)), new NullLogger());
    }

    private function collected(): ContactCollected
    {
        return new ContactCollected(self::ID, self::ID, self::ID, [self::ID], new \DateTimeImmutable(self::AT));
    }

    private function forgotten(): ContactForgotten
    {
        return new ContactForgotten(self::ID, self::ID, self::ID, new \DateTimeImmutable(self::AT));
    }

    private function leftWithoutOrganization(): ContactsLeftWithoutOrganization
    {
        return new ContactsLeftWithoutOrganization(self::ID, self::ID, self::ID, [], new \DateTimeImmutable(self::AT));
    }
}

/**
 * A reaction publishing an event of its own.
 */
final readonly class Publishing implements Reaction
{
    /**
     * @param \Closure(): object $event
     */
    public function __construct(private Events $events, private \Closure $event)
    {
    }

    public function commandsFor(object $event): array
    {
        return [new CommandToSend($event)];
    }

    public function send(CommandToSend $command): void
    {
        $this->events->publish(($this->event)());
    }
}

/**
 * Keeps what goes to the delivery, then delivers it.
 */
final class Recording implements Delivery
{
    /** @var list<TransportedEvent> */
    public private(set) array $events = [];

    public function __construct(private readonly Delivery $delivery)
    {
    }

    public function deliver(TransportedEvent $event): void
    {
        $this->events[] = $event;
        $this->delivery->deliver($event);
    }
}
