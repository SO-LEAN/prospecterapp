<?php

declare(strict_types=1);

namespace Tests\PHPStan\EventStorming;

use App\Shop\Command\AddABookCommand;
use App\Shop\Controller\AddItemController;
use App\Shop\Controller\CheckOutController;
use App\Shop\Controller\ShareCartController;
use App\Shop\Resource\CartLineLinksResource;
use App\Shop\Resource\CartLineResource;
use App\Shop\Resource\CartLinksResource;
use App\Shop\Resource\CartResource;
use App\Shop\Resource\CartSecretResource;
use App\Shop\Security\Buyer;
use App\Shop\Security\CartVoter;
use PhpParser\Node;
use PHPStan\Analyser\Error;
use PHPStan\Collectors\Collector;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Domain\Exception\BusinessException;
use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;
use Prospecter\Core\SharedKernel\Domain\Exception\NotAllowed;
use Prospecter\Core\Shop\Application\Cart\AddItem\AddItem;
use Prospecter\Core\Shop\Application\Cart\CartKeeper;
use Prospecter\Core\Shop\Application\Cart\ConsultCart\CartView;
use Prospecter\Core\Shop\Application\Cart\ConsultCart\ConsultCart;
use Prospecter\Core\Shop\Application\Cart\ConsultCart\ConsultCartOutput;
use Prospecter\Core\Shop\Application\Policy\AddAgainPolicy;
use Prospecter\Core\Shop\Application\Policy\AddEachAgainPolicy;
use Prospecter\Core\Shop\Application\Policy\RefillPolicy;
use Prospecter\Core\Shop\Domain\Event\CartAbandoned;
use Prospecter\Core\Shop\Domain\Event\CartClosed;
use Prospecter\Core\Shop\Domain\Event\CartEmptied;
use Prospecter\Core\Shop\Domain\Event\CartPaid;
use Prospecter\Core\Shop\Domain\Exception\BuyersOnly;
use Prospecter\Core\Shop\Domain\Model\Cart;
use Prospecter\Core\Shop\Domain\Port\Stock;
use Prospecter\Core\Shop\Domain\Repository\CartRepository;
use Prospecter\PHPStan\EventStorming\CallsCollector;
use Prospecter\PHPStan\EventStorming\ClassFactsCollector;
use Prospecter\PHPStan\EventStorming\ConditionalLinesCollector;
use Prospecter\PHPStan\EventStorming\EventStormingFactsRule;

/**
 * @extends RuleTestCase<EventStormingFactsRule>
 */
final class EventStormingFactsRuleTest extends RuleTestCase
{
    private const string FIXTURES = __DIR__.'/Fixtures/src';

    /** The folder of each namespace of the fixture's context and of its delivery. */
    private const array SHOP = ['Prospecter\\Core\\Shop\\' => self::FIXTURES.'/Shop', 'App\\Shop\\' => self::FIXTURES.'/App/Shop'];

    private const string ADD_ITEM = AddItem::class;

    private const string CONSULT_CART = ConsultCart::class;

    private const string CART = Cart::class;

    protected function getRule(): Rule
    {
        return new EventStormingFactsRule();
    }

    /**
     * @return list<Collector<Node, mixed>>
     */
    protected function getCollectors(): array
    {
        return [new ClassFactsCollector(), new CallsCollector(), new ConditionalLinesCollector()];
    }

    public function testAHandlerTellsWhatItHandlesAndDependsOn(): void
    {
        self::assertContains(
            ['name' => self::ADD_ITEM.'Handler', 'interfaces' => [CommandHandler::class], 'parameters' => [[self::ADD_ITEM]], 'returns' => [], 'mayReturnNothing' => false, 'dependencies' => [Stock::class, Cart::class], 'roles' => [], 'routes' => [], 'optionalParameters' => [], 'offers' => [], 'holds' => [], 'outputPorts' => [], 'presents' => [], 'console' => false, 'changes' => [], 'grants' => [], 'parents' => []],
            $this->shopFacts()['classes'],
        );
    }

    public function testAMethodCallsTheMethodOfTheTypeItCallsItOn(): void
    {
        self::assertContains(
            ['caller' => self::ADD_ITEM.'Handler', 'callerMethod' => '__invoke', 'target' => self::CART, 'targetMethod' => 'add', 'conditional' => false, 'arm' => null, 'returns' => [], 'arguments' => [], 'firstParameter' => [self::ADD_ITEM]],
            $this->shopFacts()['calls'],
        );
    }

    public function testANamedConstructorCreatesItsOwnClass(): void
    {
        self::assertContains(
            ['caller' => self::ADD_ITEM, 'callerMethod' => 'ofABook', 'target' => self::ADD_ITEM, 'targetMethod' => '__construct', 'conditional' => false, 'arm' => null, 'returns' => [self::ADD_ITEM], 'arguments' => [], 'firstParameter' => []],
            $this->shopFacts()['calls'],
        );
    }

    public function testACallTellsTheClassesItsResultIsOf(): void
    {
        self::assertContains(
            ['caller' => CartKeeper::class, 'callerMethod' => 'keepANewCart', 'target' => self::CART, 'targetMethod' => 'open', 'conditional' => false, 'arm' => null, 'returns' => [self::CART], 'arguments' => [], 'firstParameter' => []],
            $this->shopFacts()['calls'],
        );
    }

    public function testACallTellsTheClassesItsArgumentsAreOf(): void
    {
        self::assertContains(
            ['caller' => CartKeeper::class, 'callerMethod' => 'keepANewCart', 'target' => CartRepository::class, 'targetMethod' => 'save', 'conditional' => false, 'arm' => null, 'returns' => [], 'arguments' => [self::CART], 'firstParameter' => []],
            $this->shopFacts()['calls'],
        );
    }

    public function testACallTellsTheClassesItsMethodsFirstParameterIsOfAsTheConditionsItRunsUnderNarrowThem(): void
    {
        self::assertSame([CartPaid::class], $this->callOf(RefillPolicy::class, '__invoke', self::ADD_ITEM)['firstParameter'] ?? null);
    }

    public function testAnObjectCreatedInABranchIsCreatedUnderACondition(): void
    {
        self::assertContains(
            ['caller' => self::CART, 'callerMethod' => 'empty', 'target' => CartEmptied::class, 'targetMethod' => '__construct', 'conditional' => true, 'arm' => null, 'returns' => [CartEmptied::class], 'arguments' => [], 'firstParameter' => []],
            $this->shopFacts()['calls'],
        );
    }

    public function testAnObjectCreatedAfterAnEarlyReturnIsCreatedUnderACondition(): void
    {
        self::assertContains(
            ['caller' => self::CART, 'callerMethod' => 'close', 'target' => CartClosed::class, 'targetMethod' => '__construct', 'conditional' => true, 'arm' => null, 'returns' => [CartClosed::class], 'arguments' => [], 'firstParameter' => []],
            $this->shopFacts()['calls'],
        );
    }

    public function testAnObjectCreatedInAnArmOfAMatchTellsTheChoiceAndTheArm(): void
    {
        self::assertContains(
            ['caller' => self::CART, 'callerMethod' => 'settle', 'target' => CartPaid::class, 'targetMethod' => '__construct', 'conditional' => true, 'arm' => ['choice' => self::CART.'::settle#0', 'index' => 0], 'returns' => [CartPaid::class], 'arguments' => [], 'firstParameter' => []],
            $this->shopFacts()['calls'],
        );
    }

    public function testAnObjectCreatedInTheElseOfAnIfTellsItsSecondArm(): void
    {
        self::assertContains(
            ['caller' => self::CART, 'callerMethod' => 'abandon', 'target' => CartAbandoned::class, 'targetMethod' => '__construct', 'conditional' => true, 'arm' => ['choice' => self::CART.'::abandon#0', 'index' => 1], 'returns' => [CartAbandoned::class], 'arguments' => [], 'firstParameter' => []],
            $this->shopFacts()['calls'],
        );
    }

    public function testACallInTheFirstBranchOfAnIfThatHasAnElseTellsItsFirstArm(): void
    {
        self::assertContains(
            ['caller' => self::CART, 'callerMethod' => 'abandon', 'target' => self::CART, 'targetMethod' => 'forget', 'conditional' => true, 'arm' => ['choice' => self::CART.'::abandon#0', 'index' => 0], 'returns' => [], 'arguments' => [], 'firstParameter' => []],
            $this->shopFacts()['calls'],
        );
    }

    public function testAnObjectCreatedInAnArmUnderALoneConditionTellsNoArm(): void
    {
        self::assertContains(
            ['caller' => self::CART, 'callerMethod' => 'settleAll', 'target' => CartPaid::class, 'targetMethod' => '__construct', 'conditional' => true, 'arm' => null, 'returns' => [CartPaid::class], 'arguments' => [], 'firstParameter' => []],
            $this->shopFacts()['calls'],
        );
    }

    public function testAnObjectCreatedInAnArmOfAChoiceInAnArmOfAnotherTellsNoArm(): void
    {
        self::assertContains(
            ['caller' => self::CART, 'callerMethod' => 'decide', 'target' => CartPaid::class, 'targetMethod' => '__construct', 'conditional' => true, 'arm' => null, 'returns' => [CartPaid::class], 'arguments' => [], 'firstParameter' => []],
            $this->shopFacts()['calls'],
        );
    }

    public function testAnObjectCreatedInATernarysElseTellsTheSecondArmOfItsMethodsSecondChoice(): void
    {
        self::assertContains(
            ['caller' => self::CART, 'callerMethod' => 'settleLater', 'target' => CartAbandoned::class, 'targetMethod' => '__construct', 'conditional' => true, 'arm' => ['choice' => self::CART.'::settleLater#1', 'index' => 1], 'returns' => [CartAbandoned::class], 'arguments' => [], 'firstParameter' => []],
            $this->shopFacts()['calls'],
        );
    }

    public function testAnObjectCreatedOnTheRightOfAShortTernaryIsCreatedUnderALoneCondition(): void
    {
        self::assertContains(
            ['caller' => self::CART, 'callerMethod' => 'emptyUnless', 'target' => CartEmptied::class, 'targetMethod' => '__construct', 'conditional' => true, 'arm' => null, 'returns' => [CartEmptied::class], 'arguments' => [], 'firstParameter' => []],
            $this->shopFacts()['calls'],
        );
    }

    public function testAnObjectCreatedInAnElseifTellsItsArm(): void
    {
        self::assertContains(
            ['caller' => self::CART, 'callerMethod' => 'settleBy', 'target' => CartPaid::class, 'targetMethod' => '__construct', 'conditional' => true, 'arm' => ['choice' => self::CART.'::settleBy#0', 'index' => 1], 'returns' => [CartPaid::class], 'arguments' => [], 'firstParameter' => []],
            $this->shopFacts()['calls'],
        );
    }

    public function testAClassTellsItsPublicMethodsThatReturnNothingAndWriteItsPropertiesThemselvesOrThroughItsOtherMethods(): void
    {
        self::assertSame(['add', 'empty', 'close', 'settle', 'abandon', 'settleAll', 'decide', 'settleLater', 'emptyUnless', 'settleBy', 'reopen'], $this->classFactsOf(self::CART)['changes'] ?? null);
    }

    public function testAQueryHandlerTellsWhatItsOutputPortPresents(): void
    {
        self::assertSame([CartView::class], $this->classFactsOf(self::CONSULT_CART.'Handler')['presents'] ?? null);
    }

    public function testAQueryHandlerTellsItsOutputPort(): void
    {
        self::assertSame([ConsultCartOutput::class], $this->classFactsOf(self::CONSULT_CART.'Handler')['outputPorts'] ?? null);
    }

    public function testAClassTellsTheDescriptionOfEachParameterItMayGoWithout(): void
    {
        self::assertSame(['checkOut' => 'Check the cart out. Offered only while it holds an item', 'share' => ''], $this->classFactsOf(CartLinksResource::class)['optionalParameters'] ?? null);
    }

    public function testALinksResourceTellsTheRouteEachOfItsParametersOffers(): void
    {
        self::assertSame(['addItem' => ['api_cart_add_item'], 'checkOut' => ['api_cart_check_out', 'api_cart_pay']], $this->classFactsOf(CartLinksResource::class)['offers'] ?? null);
    }

    public function testAClassHoldsTheClassesItsPublicPropertiesAndTheirListsAreOf(): void
    {
        self::assertSame([CartLinksResource::class, CartLineResource::class], $this->classFactsOf(CartResource::class)['holds'] ?? null);
    }

    public function testAPropertyWhoseTypeNamesSeveralClassesHoldsEachOfThem(): void
    {
        self::assertEqualsCanonicalizing([CartLineLinksResource::class, CartSecretResource::class], $this->classFactsOf(CartLineResource::class)['holds'] ?? null);
    }

    public function testAClassTellsTheRolesItsAttributesRequire(): void
    {
        self::assertSame(['ROLE_USER', 'ROLE_PROSPECTOR'], $this->classFactsOf(AddItemController::class)['roles'] ?? null);
    }

    public function testAClassTellsTheRoleAClassConstantGivesItsAttribute(): void
    {
        self::assertSame(['ROLE_BUYER'], $this->classFactsOf(CheckOutController::class)['roles'] ?? null);
    }

    public function testTheAttributeAVoterGrantsIsNoRole(): void
    {
        self::assertSame([], $this->classFactsOf(ShareCartController::class)['roles'] ?? null);
    }

    public function testAUserOfTheSecurityTellsTheRolesItsConstantsName(): void
    {
        self::assertSame(['ROLE_BUYER', 'ROLE_SHOP_ADMINISTRATOR'], $this->classFactsOf(Buyer::class)['grants'] ?? null);
    }

    public function testAClassThatIsNoUserGrantsNoRole(): void
    {
        self::assertSame([], $this->classFactsOf(CartVoter::class)['grants'] ?? null);
    }

    public function testAClassTellsTheClassesItExtends(): void
    {
        self::assertSame([NotAllowed::class, BusinessRuleViolation::class, BusinessException::class, \DomainException::class, \LogicException::class, \Exception::class], $this->classFactsOf(BuyersOnly::class)['parents'] ?? null);
    }

    public function testAClassTellsItIsACommandOfTheConsole(): void
    {
        self::assertSame([true, false], [$this->classFactsOf(AddABookCommand::class)['console'] ?? null, $this->classFactsOf(AddItemController::class)['console'] ?? null]);
    }

    public function testAControllerTellsTheNameOfItsRoute(): void
    {
        self::assertSame(['api_cart_add_item'], $this->classFactsOf(AddItemController::class)['routes'] ?? null);
    }

    public function testAPolicyTellsTheCommandItMaySend(): void
    {
        $policy = $this->classFactsOf(AddAgainPolicy::class);

        self::assertSame([[self::ADD_ITEM], true], [$policy['returns'] ?? null, $policy['mayReturnNothing'] ?? null]);
    }

    public function testAPolicyTellsTheCommandItSendsForEachAggregateItReads(): void
    {
        $policy = $this->classFactsOf(AddEachAgainPolicy::class);

        self::assertSame([[self::ADD_ITEM], true], [$policy['returns'] ?? null, $policy['mayReturnNothing'] ?? null]);
    }

    /**
     * @return array<mixed>|null the first call of the caller's method to the target
     */
    private function callOf(string $caller, string $method, string $target): ?array
    {
        $call = array_find($this->shopFacts()['calls'], static fn (mixed $call): bool => \is_array($call) && $caller === $call['caller'] && $method === $call['callerMethod'] && $target === $call['target']);

        return \is_array($call) ? $call : null;
    }

    /**
     * @return array<mixed>|null
     */
    private function classFactsOf(string $class): ?array
    {
        $facts = array_find($this->shopFacts()['classes'], static fn (mixed $facts): bool => \is_array($facts) && $class === $facts['name']);

        return \is_array($facts) ? $facts : null;
    }

    /**
     * @return array{classes: list<mixed>, calls: list<mixed>}
     */
    private function shopFacts(): array
    {
        $files = self::filesIn(self::FIXTURES);
        self::autoloadTheShop();
        $errors = $this->gatherAnalyserErrors($files);
        $facts = array_find($errors, static fn (Error $error): bool => EventStormingFactsRule::IDENTIFIER === $error->getIdentifier());
        self::assertNotNull($facts, implode("\n", array_map(static fn (Error $error): string => $error->getMessage(), $errors)));

        /** @var array{classes: list<mixed>, calls: list<mixed>} */
        return $facts->getMetadata();
    }

    /**
     * The reflection of PHPStan finds the classes an autoloader knows: the fixture's context and its delivery get one.
     */
    private static function autoloadTheShop(): void
    {
        spl_autoload_register(static function (string $class): void {
            foreach (self::SHOP as $namespace => $folder) {
                $file = $folder.'/'.str_replace('\\', '/', substr($class, \strlen($namespace))).'.php';
                if (str_starts_with($class, $namespace) && is_file($file)) {
                    require_once $file;
                }
            }
        });
    }

    /**
     * @return list<string>
     */
    private static function filesIn(string $directory): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo) {
                $files[] = $file->getPathname();
            }
        }
        sort($files);

        return $files;
    }
}
