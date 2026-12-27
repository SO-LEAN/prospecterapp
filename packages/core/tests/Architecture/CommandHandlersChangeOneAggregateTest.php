<?php

declare(strict_types=1);

namespace Tests\Core\Architecture;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\Exchange\PlanBookedAppointment\PlanBookedAppointmentHandler;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Tests\Core\Architecture\Fixture\RemovesEachOrganizationThroughAMethodHandler;
use Tests\Core\Architecture\Fixture\SavesAnOrganizationAndAToDoHandler;
use Tests\Core\Architecture\Fixture\SavesEachOrganizationHandler;
use Tests\Core\Architecture\Fixture\SavesOneOrganizationHandler;
use Tests\Core\Architecture\Fixture\SavesOrRemovesOneOrganizationHandler;

/**
 * A use case changes one aggregate (ADR 0023, 0243). So a command handler never saves or removes an aggregate in a
 * loop, nor through two of its repositories: a gesture or a reaction that changes several aggregates sends one command
 * per aggregate. The test reads each handler's code: a `foreach` whose body, or a method of the handler that the body
 * calls, saves or removes through one of the handler's repositories; or the whole handler saving or removing through
 * two of them. A stored file is not an aggregate. The exceptions are named, each with its reason.
 */
class CommandHandlersChangeOneAggregateTest extends TestCase
{
    private const string REPOSITORY = '\\Domain\\Repository\\';
    private const string SHARED_KERNEL = 'SharedKernel/';

    /**
     * The command handlers that change several aggregates on purpose, each with its reason.
     */
    private const array EXCEPTIONS = [
        PlanBookedAppointmentHandler::class => 'ADR 0164: meeting the booker is what makes them a contact to attach, so the reaction writes the contact to attach and the planned exchange in one unit.',
    ];

    public function testOnlyTheExceptionsChangeSeveralAggregates(): void
    {
        $this->assertSame([], array_values(array_diff(self::handlersChangingSeveralAggregates(), array_keys(self::EXCEPTIONS))));
    }

    public function testEachExceptionStillChangesSeveralAggregates(): void
    {
        $this->assertSame([], array_values(array_diff(array_keys(self::EXCEPTIONS), self::handlersChangingSeveralAggregates())));
    }

    public function testAHandlerThatSavesInALoopChangesSeveralAggregates(): void
    {
        $this->assertTrue(self::changesSeveralAggregates(SavesEachOrganizationHandler::class));
    }

    public function testAHandlerWhoseLoopCallsAMethodThatRemovesChangesSeveralAggregates(): void
    {
        $this->assertTrue(self::changesSeveralAggregates(RemovesEachOrganizationThroughAMethodHandler::class));
    }

    public function testAHandlerThatSavesThroughTwoRepositoriesChangesSeveralAggregates(): void
    {
        $this->assertTrue(self::changesSeveralAggregates(SavesAnOrganizationAndAToDoHandler::class));
    }

    public function testAHandlerThatSavesOrRemovesThroughOneRepositoryChangesOneAggregate(): void
    {
        $this->assertFalse(self::changesSeveralAggregates(SavesOrRemovesOneOrganizationHandler::class));
    }

    public function testAHandlerThatSavesAfterItsLoopChangesOneAggregate(): void
    {
        $this->assertFalse(self::changesSeveralAggregates(SavesOneOrganizationHandler::class));
    }

    /**
     * @return list<class-string<CommandHandler>>
     */
    private static function handlersChangingSeveralAggregates(): array
    {
        return array_values(array_filter(self::commandHandlers(), self::changesSeveralAggregates(...)));
    }

    /**
     * @return list<class-string<CommandHandler>> sorted
     */
    private static function commandHandlers(): array
    {
        $root = dirname(__DIR__, 2).'/src/';
        $handlers = [];

        foreach (glob($root.'*/Application/{*,*/*}/*Handler.php', \GLOB_BRACE) ?: [] as $file) {
            $class = 'Prospecter\\Core\\'.str_replace(['/', '.php'], ['\\', ''], substr($file, strlen($root)));

            if (!str_starts_with(substr($file, strlen($root)), self::SHARED_KERNEL) && is_a($class, CommandHandler::class, true)) {
                $handlers[] = $class;
            }
        }

        sort($handlers);

        return $handlers;
    }

    /**
     * @param class-string $handler
     */
    private static function changesSeveralAggregates(string $handler): bool
    {
        $repositories = self::repositoriesOf($handler);
        if ([] === $repositories) {
            return false;
        }

        $code = HandlerCode::of($handler);
        $change = sprintf('/\$this->(%s)->(?:save|remove)\(/', implode('|', $repositories));

        return self::changesInALoop($code, $change) || 1 < count(self::repositoriesChangedIn($code->whole(), $change));
    }

    private static function changesInALoop(HandlerCode $code, string $change): bool
    {
        return array_any($code->loopBodies(), static fn (string $body): bool => 1 === preg_match($change, $code->withTheMethodsItCalls($body)));
    }

    /**
     * @return list<string> the names of the repositories the code saves or removes through, each once
     */
    private static function repositoriesChangedIn(string $code, string $change): array
    {
        preg_match_all($change, $code, $changes);

        return array_values(array_unique($changes[1]));
    }

    /**
     * @param class-string $handler
     *
     * @return list<string> the names of the properties that hold a repository
     */
    private static function repositoriesOf(string $handler): array
    {
        $constructor = new \ReflectionClass($handler)->getConstructor();
        $parameters = $constructor?->getParameters() ?? [];
        $repositories = array_filter($parameters, static fn (\ReflectionParameter $parameter): bool => str_contains((string) $parameter->getType(), self::REPOSITORY));

        return array_values(array_map(static fn (\ReflectionParameter $parameter): string => $parameter->getName(), $repositories));
    }
}
