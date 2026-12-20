<?php

declare(strict_types=1);

namespace Tests\Core\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\EventHandler;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Application\Handler\RefusalTranslatingCommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\RefusalTranslatingQueryHandler;

/**
 * The domain does not cross the application (ADR 0035). What a client sends (requests) and receives (responses,
 * refusals) is plain data, never a class from a Domain namespace. A query's read model also crosses with methods that
 * only read (ADR 0088): they change no state and ask no port.
 */
class ApplicationBoundaryTest extends TestCase
{
    private const string NAMESPACE = 'Prospecter\Core\\';
    private const array REFUSAL_TRANSLATIONS = [RefusalTranslatingCommandHandler::class, RefusalTranslatingQueryHandler::class];

    #[DataProvider('handlersCalledByAClient')]
    public function testAHandlerTakesAndAnswersNoDomainClass(string $handler): void
    {
        $invoke = new \ReflectionMethod($handler, '__invoke');

        $this->assertSame([], $this->domainClassesIn([$invoke->getParameters()[0]->getType(), $invoke->getReturnType()]));
    }

    #[DataProvider('handlers')]
    public function testAHandlerIsCalledThroughTheRefusalTranslation(string $handler): void
    {
        $this->assertTrue(
            is_a($handler, CommandHandler::class, true) || is_a($handler, QueryHandler::class, true) || is_a($handler, EventHandler::class, true),
            'A handler implements CommandHandler or QueryHandler, so that the translation of the refusals decorates it, or EventHandler, called within a command decorated so',
        );
    }

    /**
     * @param class-string $dataStructure
     */
    #[DataProvider('dataStructures')]
    public function testARequestOrAResponseCarriesNoDomainClass(string $dataStructure): void
    {
        $properties = new \ReflectionClass($dataStructure)->getProperties(\ReflectionProperty::IS_PUBLIC);

        $this->assertSame([], $this->domainClassesIn(array_map(static fn (\ReflectionProperty $property): ?\ReflectionType => $property->getType(), $properties)));
    }

    /**
     * @param class-string $readModel
     */
    #[DataProvider('readModels')]
    public function testAReadModelIsReadonly(string $readModel): void
    {
        $this->assertTrue(new \ReflectionClass($readModel)->isReadOnly());
    }

    /**
     * @param class-string $readModel
     */
    #[DataProvider('readModels')]
    public function testAReadModelHasNoMethodThatChangesState(string $readModel): void
    {
        $this->assertSame([], self::methodsChangingState(new \ReflectionClass($readModel)));
    }

    /**
     * @param class-string $readModel
     */
    #[DataProvider('readModels')]
    public function testAReadModelHoldsNoService(string $readModel): void
    {
        $this->assertSame([], self::servicesHeldBy(new \ReflectionClass($readModel)));
    }

    /**
     * @return iterable<string, array{class-string}>
     */
    public static function handlers(): iterable
    {
        foreach (self::applicationClasses() as $class) {
            if (str_ends_with($class, 'Handler') && !in_array($class, self::REFUSAL_TRANSLATIONS, true) && !interface_exists($class)) {
                yield $class => [$class];
            }
        }
    }

    /**
     * The command and query handlers. An event handler reacts to a domain event inside the core, and no client
     * calls it.
     *
     * @return iterable<string, array{class-string}>
     */
    public static function handlersCalledByAClient(): iterable
    {
        foreach (self::handlers() as $name => [$handler]) {
            if (!is_a($handler, EventHandler::class, true)) {
                yield $name => [$handler];
            }
        }
    }

    /**
     * Every application layer class that exposes public properties: the requests, the responses and what they
     * carry.
     *
     * @return iterable<string, array{class-string}>
     */
    public static function dataStructures(): iterable
    {
        foreach (self::applicationClasses() as $class) {
            if ([] !== new \ReflectionClass($class)->getProperties(\ReflectionProperty::IS_PUBLIC)) {
                yield $class => [$class];
            }
        }
    }

    /**
     * The data structures a client reads, except the presenters that keep an answer, the refusals and the enums.
     *
     * @return iterable<string, array{class-string}>
     */
    public static function readModels(): iterable
    {
        foreach (self::dataStructures() as $name => [$dataStructure]) {
            if (!self::isPresenterRefusalOrEnum(new \ReflectionClass($dataStructure))) {
                yield $name => [$dataStructure];
            }
        }
    }

    /**
     * @param \ReflectionClass<object> $class
     */
    private static function isPresenterRefusalOrEnum(\ReflectionClass $class): bool
    {
        return $class->isEnum() || $class->implementsInterface(\Throwable::class) || array_any($class->getInterfaceNames(), static fn (string $interface): bool => str_ends_with($interface, 'Output'));
    }

    /**
     * @param \ReflectionClass<object> $class
     *
     * @return list<string> the public methods that return nothing: only a change of state would justify them
     */
    private static function methodsChangingState(\ReflectionClass $class): array
    {
        $commands = array_filter($class->getMethods(\ReflectionMethod::IS_PUBLIC), static fn (\ReflectionMethod $method): bool => !$method->isStatic() && !$method->isConstructor() && in_array((string) $method->getReturnType(), ['void', 'never'], true));

        return array_values(array_map(static fn (\ReflectionMethod $method): string => $method->getName(), $commands));
    }

    /**
     * @param \ReflectionClass<object> $class
     *
     * @return list<string> the properties that hold a port or a service, which a method would ask
     */
    private static function servicesHeldBy(\ReflectionClass $class): array
    {
        $services = array_filter($class->getProperties(), static fn (\ReflectionProperty $property): bool => $property->getType() instanceof \ReflectionNamedType && interface_exists($property->getType()->getName()));

        return array_values(array_map(static fn (\ReflectionProperty $property): string => $property->getName(), $services));
    }

    /**
     * @return list<class-string>
     */
    private static function applicationClasses(): array
    {
        $root = dirname(__DIR__, 2).'/src/';
        $classes = [];

        foreach (glob($root.'*/Application', GLOB_ONLYDIR) ?: [] as $application) {
            foreach (FilesUnder::the($application) as $path) {
                $class = self::NAMESPACE.str_replace(['/', '.php'], ['\\', ''], substr($path, strlen($root)));

                if (class_exists($class)) {
                    $classes[] = $class;
                }
            }
        }

        sort($classes);

        return $classes;
    }

    /**
     * @param list<\ReflectionType|null> $types
     *
     * @return list<string>
     */
    private function domainClassesIn(array $types): array
    {
        $names = [];

        foreach ($types as $type) {
            $names = [...$names, ...$this->namesOf($type)];
        }

        return array_values(array_filter($names, static fn (string $name): bool => str_contains($name, '\Domain\\')));
    }

    /**
     * @return list<string>
     */
    private function namesOf(?\ReflectionType $type): array
    {
        return match (true) {
            $type instanceof \ReflectionNamedType => [$type->getName()],
            $type instanceof \ReflectionUnionType, $type instanceof \ReflectionIntersectionType => array_merge(...array_map($this->namesOf(...), $type->getTypes())),
            default => [],
        };
    }
}
