<?php

declare(strict_types=1);

namespace Tests\PHPStan\EventStorming;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\EventHandler;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\PHPStan\EventStorming\Arm;
use Prospecter\PHPStan\EventStorming\Call;
use Prospecter\PHPStan\EventStorming\ClassFacts;
use Prospecter\PHPStan\EventStorming\Facts;

final class FactsTest extends TestCase
{
    public function testTheFactsAreReadFromWhatTheCollectorsHandOver(): void
    {
        $facts = Facts::read([
            'classes' => [['name' => 'A', 'interfaces' => ['I'], 'parameters' => [['B']], 'returns' => ['C'], 'mayReturnNothing' => true, 'dependencies' => ['D'], 'roles' => ['ROLE_USER'], 'routes' => ['api_a'], 'optionalParameters' => ['open' => 'Offered only while it is closed'], 'outputPorts' => ['G'], 'presents' => ['E'], 'console' => true, 'changes' => ['h'], 'offers' => ['open' => ['api_open', 'api_reopen'], 0 => ['api_unnamed'], 'close' => ['api_close']], 'holds' => ['H'], 'grants' => ['ROLE_I'], 'parents' => ['J']]],
            'calls' => [['caller' => 'A', 'callerMethod' => '__invoke', 'target' => 'F', 'targetMethod' => 'g', 'conditional' => true]],
        ]);

        self::assertEquals(
            new Facts([new ClassFacts('A', ['I'], [['B']], ['C'], true, ['D'], ['ROLE_USER'], ['E'], ['api_a'], ['open' => 'Offered only while it is closed'], ['G'], console: true, changes: ['h'], offers: ['open' => ['api_open', 'api_reopen'], 'close' => ['api_close']], holds: ['H'], grants: ['ROLE_I'], parents: ['J'])], [new Call('A', '__invoke', 'F', 'g', true)]),
            $facts,
        );
    }

    public function testACallTellsTheArmOfTheChoiceItHappensIn(): void
    {
        $facts = Facts::read([
            'calls' => [['caller' => 'A', 'callerMethod' => 'b', 'target' => 'F', 'targetMethod' => 'g', 'conditional' => true, 'arm' => ['choice' => 'A::b#0', 'index' => 1]]],
        ]);

        self::assertEquals([new Call('A', 'b', 'F', 'g', true, new Arm('A::b#0', 1))], $facts->calls);
    }

    public function testAnArmWithoutItsRankIsNone(): void
    {
        $facts = Facts::read([
            'calls' => [['caller' => 'A', 'callerMethod' => 'b', 'target' => 'F', 'targetMethod' => 'g', 'conditional' => true, 'arm' => ['choice' => 'A::b#0']]],
        ]);

        self::assertEquals([new Call('A', 'b', 'F', 'g', true)], $facts->calls);
    }

    public function testACallIsReadWithTheClassesItReturnsAndTakes(): void
    {
        $facts = Facts::read(['calls' => [['caller' => 'A', 'callerMethod' => 'b', 'target' => 'C', 'targetMethod' => 'save', 'conditional' => false, 'returns' => ['D'], 'arguments' => ['E', 1]]]]);

        self::assertEquals([new Call('A', 'b', 'C', 'save', returns: ['D'], arguments: ['E'])], $facts->calls);
    }

    public function testACallIsReadWithTheClassesItsMethodsFirstParameterIsOf(): void
    {
        $facts = Facts::read(['calls' => [['caller' => 'A', 'callerMethod' => '__invoke', 'target' => 'C', 'targetMethod' => '__construct', 'conditional' => true, 'firstParameter' => ['E', 1]]]]);

        self::assertEquals([new Call('A', '__invoke', 'C', '__construct', true, firstParameter: ['E'])], $facts->calls);
    }

    public function testTheContextsAreThoseWhoseApplicationHandlesAMessageSorted(): void
    {
        $facts = new Facts([
            new ClassFacts('Prospecter\Core\Till\Application\Pay\PayHandler', [CommandHandler::class]),
            new ClassFacts('Prospecter\Core\Shop\Application\ConsultCart\ConsultCartHandler', [QueryHandler::class]),
            new ClassFacts('Prospecter\Core\Stock\Application\Policy\RefillPolicy', [Policy::class]),
            new ClassFacts('Prospecter\Core\Mail\Application\Send\SendHandler', [EventHandler::class]),
            new ClassFacts('Prospecter\Core\Gift\Domain\Model\Gift'),
            new ClassFacts('App\Till\Controller\PayController', [CommandHandler::class]),
        ], []);

        self::assertSame(['Mail', 'Shop', 'Stock', 'Till'], $facts->contexts());
    }

    public function testTheSharedKernelHasNoWall(): void
    {
        $facts = new Facts([new ClassFacts('Prospecter\Core\SharedKernel\Application\Ping\PingHandler', [CommandHandler::class])], []);

        self::assertSame([], $facts->contexts());
    }
}
