<?php

declare(strict_types=1);

namespace Tests\Core\Architecture;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Campaigns\Application\Recipient\ForgetRecipientOfForgottenContact\ForgetRecipientOfForgottenContactHandler;
use Prospecter\Core\Connectors\Application\Connection\CheckMyConnections\CheckMyConnectionsHandler;
use Prospecter\Core\PersonalData\Application\Contact\ForgetContactLeftUnattached\ForgetContactLeftUnattachedHandler;
use Prospecter\Core\PersonalData\Application\Contact\ForgetContactsLeftWithoutOrganization\ForgetContactsLeftWithoutOrganizationHandler;
use Prospecter\Core\Prospecting\Application\Contact\AttachCollectedContact\AttachCollectedContactHandler;
use Prospecter\Core\Prospecting\Application\Exchange\EraseExchangesOfContactLeftUnattached\EraseExchangesOfContactLeftUnattachedHandler;
use Prospecter\Core\Prospecting\Application\Exchange\KeepExchangesOfAttachedContact\KeepExchangesOfAttachedContactHandler;
use Prospecter\Core\Prospecting\Application\Exchange\KeepExchangesOfForgottenContact\KeepExchangesOfForgottenContactHandler;
use Prospecter\Core\Prospecting\Application\Exchange\StopKeepingExchanges\StopKeepingExchangesHandler;
use Prospecter\Core\Prospecting\Application\Organization\StopProspecting\StopProspectingHandler;
use Prospecter\Core\Prospecting\Application\ToDo\EraseToDosOfForgottenContact\EraseToDosOfForgottenContactHandler;
use Prospecter\Core\Prospecting\Application\ToDo\KeepToDosOfAttachedContact\KeepToDosOfAttachedContactHandler;
use Prospecter\Core\Prospecting\Application\ToDo\StopKeepingToDos\StopKeepingToDosHandler;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;

/**
 * A use case changes one aggregate (ADR 0023, 0243). So a command handler never saves or removes an aggregate in a
 * loop: a reaction that changes several aggregates sends one command per aggregate. The test reads each handler's
 * code: a `foreach` whose body, or a method of the handler that the body calls, saves or removes through one of the
 * handler's repositories. A file in the storage is no aggregate.
 *
 * The handlers not split yet are listed. A listed handler that no longer breaks the rule fails the test too, so the
 * list only shrinks.
 */
class CommandHandlersChangeOneAggregateTest extends TestCase
{
    private const string REPOSITORY = '\\Domain\\Repository\\';
    private const string SHARED_KERNEL = 'SharedKernel/';
    private const array NOT_SPLIT_YET = [
        ForgetRecipientOfForgottenContactHandler::class,
        CheckMyConnectionsHandler::class,
        ForgetContactLeftUnattachedHandler::class,
        ForgetContactsLeftWithoutOrganizationHandler::class,
        AttachCollectedContactHandler::class,
        EraseExchangesOfContactLeftUnattachedHandler::class,
        KeepExchangesOfAttachedContactHandler::class,
        KeepExchangesOfForgottenContactHandler::class,
        StopKeepingExchangesHandler::class,
        StopProspectingHandler::class,
        EraseToDosOfForgottenContactHandler::class,
        KeepToDosOfAttachedContactHandler::class,
        StopKeepingToDosHandler::class,
    ];

    public function testOnlyTheHandlersNotSplitYetChangeSeveralAggregates(): void
    {
        $this->assertSame(self::NOT_SPLIT_YET, self::handlersChangingSeveralAggregates());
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
        $change = sprintf('/\$this->(?:%s)->(?:save|remove)\(/', implode('|', $repositories));

        return array_any($code->loopBodies(), static fn (string $body): bool => 1 === preg_match($change, $code->withTheMethodsItCalls($body)));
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
