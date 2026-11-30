<?php

declare(strict_types=1);

namespace Tests\App\Shared\Messaging;

use App\Shared\CommandBus;
use App\Shared\Messaging\CommandToSend;
use App\Shared\Messaging\PolicyReaction;
use App\Shared\Persistence\ConditionFailed;
use Aws\Command;
use Aws\DynamoDb\Exception\DynamoDbException;
use Prospecter\Core\Accounts\Application\Member\RegisterTheFounder\RegisterTheFounder;
use Prospecter\Core\Accounts\Application\Policy\RegisterTheFounderPolicy;
use Prospecter\Core\Accounts\Domain\Event\AccountOpened;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Booking\Application\Appointment\ForgetAppointmentOfErasedExchange\ForgetAppointmentOfErasedExchange;
use Prospecter\Core\Booking\Application\BookingPage\CloseBooking\CloseBooking;
use Prospecter\Core\Booking\Application\Policy\ForgetAppointmentOfErasedExchangePolicy;
use Prospecter\Core\Prospecting\Contract\Event\ExchangeFactsChanged;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Symfony\Component\Messenger\MessageBusInterface;
use Tests\App\Base\ApiTestCase;
use Tests\App\Double\FailingCommands;

/**
 * A policy's commands go to the command bus, each through the decorators of its handler (ADR 0203). A command per
 * aggregate names its aggregate, so that the worker keeps it in its own inbox item (ADR 0243). The tests fail a
 * command before its use case runs, to see it sent, or to see what the reaction does with its failure.
 */
class PolicyReactionTest extends ApiTestCase
{
    public function testThePolicysCommandIsSent(): void
    {
        $sent = $this->failingWhenSent(RegisterTheFounder::class);

        $this->expectExceptionObject($sent);

        $this->react(new RegisterTheFounderPolicy(), new AccountOpened(new AccountId(self::newIdentity()), new MemberId(self::newIdentity()), new ProfileId(self::newIdentity()), self::now()));
    }

    public function testEachCommandPerAggregateIsSent(): void
    {
        $sent = $this->failingWhenSent(CloseBooking::class);

        $this->expectExceptionObject($sent);

        $this->react(self::policyReturning(['an-aggregate' => self::registration(), 'another' => self::closing()]), new \stdClass());
    }

    public function testEachCommandPerAggregateNamesItsAggregateForItsInbox(): void
    {
        $registration = self::registration();
        $closing = self::closing();

        $commands = $this->reaction(self::policyReturning(['an-aggregate' => $registration, 'another' => $closing]))->commandsFor(new \stdClass());

        $this->assertEquals([new CommandToSend($registration, 'an-aggregate'), new CommandToSend($closing, 'another')], $commands);
    }

    public function testAPolicyReturningAListInsteadOfCommandsKeyedByAggregateIsRefused(): void
    {
        $policy = new readonly class implements Policy {
            /**
             * @return list<object>
             */
            public function __invoke(object $event): array
            {
                return [new \stdClass()];
            }
        };

        $this->expectExceptionObject(new \LogicException(sprintf('%s returns a list: it keys each command by the identity of the aggregate it changes', $policy::class)));

        $this->reaction($policy)->commandsFor(new \stdClass());
    }

    public function testNoAggregateConcernedSendsNothing(): void
    {
        $this->assertSame([], $this->reaction(self::policyReturning([]))->commandsFor(new \stdClass()));
    }

    public function testASingleCommandNamesNoAggregate(): void
    {
        $event = new AccountOpened(new AccountId(self::newIdentity()), new MemberId(self::newIdentity()), new ProfileId(self::newIdentity()), self::now());

        $commands = $this->reaction(new RegisterTheFounderPolicy())->commandsFor($event);

        $this->assertEquals([new CommandToSend(new RegisterTheFounderPolicy()($event))], $commands);
    }

    public function testNoCommandSendsNothing(): void
    {
        $notSentYet = $this->failingWhenSent(ForgetAppointmentOfErasedExchange::class);

        $this->react(new ForgetAppointmentOfErasedExchangePolicy(), new ExchangeFactsChanged(self::newIdentity(), self::newIdentity(), 2, true, 'planned', null, self::now()));

        $this->expectExceptionObject($notSentYet);
        self::service(CommandBus::class)->dispatch(new ForgetAppointmentOfErasedExchange(self::newIdentity(), self::now()));
    }

    /**
     * A conflict reaches the worker as it was thrown, so that the worker applies the event again (ADR 0104). The
     * client's bus would refuse the command instead.
     */
    public function testAConflictComesBackAsItWasThrown(): void
    {
        $conflict = ConditionFailed::in(new DynamoDbException('Transaction cancelled', new Command('TransactWriteItems'), ['code' => 'TransactionCanceledException', 'body' => ['CancellationReasons' => [['Code' => 'TransactionConflict']]]]));
        self::service(FailingCommands::class)->failTheNext(RegisterTheFounder::class, $conflict);

        $this->expectExceptionObject($conflict);

        $this->react(new RegisterTheFounderPolicy(), new AccountOpened(new AccountId(self::newIdentity()), new MemberId(self::newIdentity()), new ProfileId(self::newIdentity()), self::now()));
    }

    /**
     * @param class-string $command
     */
    private function failingWhenSent(string $command): \RuntimeException
    {
        $failure = new \RuntimeException($command.' sent');
        self::service(FailingCommands::class)->failTheNext($command, $failure);

        return $failure;
    }

    private function react(Policy $policy, object $event): void
    {
        $reaction = $this->reaction($policy);

        foreach ($reaction->commandsFor($event) as $command) {
            $reaction->send($command);
        }
    }

    private function reaction(Policy $policy): PolicyReaction
    {
        return new PolicyReaction($policy, self::service(MessageBusInterface::class, 'command.bus'));
    }

    /**
     * A policy returning one command per aggregate, keyed by the aggregate's identity (ADR 0243).
     *
     * @param array<string, object> $commands
     */
    private static function policyReturning(array $commands): Policy
    {
        return new readonly class($commands) implements Policy {
            /**
             * @param array<string, object> $commands
             */
            public function __construct(private array $commands)
            {
            }

            /**
             * @return array<string, object>
             */
            public function __invoke(object $event): array
            {
                return $this->commands;
            }
        };
    }

    private static function registration(): RegisterTheFounder
    {
        return new RegisterTheFounder(self::newIdentity(), self::newIdentity(), self::newIdentity(), self::now());
    }

    private static function closing(): CloseBooking
    {
        return new CloseBooking(self::newIdentity(), self::now());
    }

    private static function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS);
    }
}
