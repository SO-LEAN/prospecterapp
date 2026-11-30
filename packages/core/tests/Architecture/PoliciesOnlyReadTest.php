<?php

declare(strict_types=1);

namespace Tests\Core\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * A policy only turns an event into its commands (ADR 0203). It is a final readonly class of its context's
 * `Application/Policy`. To send one command per aggregate, it may read the aggregates an event concerns through a
 * read model port of its own context, a `…Retriever` of `Application/Port`, and nothing else (ADR 0243). It is tested
 * alone, with that port's in-memory double.
 */
class PoliciesOnlyReadTest extends TestCase
{
    private const string READ_MODEL_PORT = '/^Prospecter\\\\Core\\\\%s\\\\Application\\\\Port\\\\\w+Retriever$/';

    /**
     * @param class-string $class
     */
    #[DataProvider('classesOfThePolicyFolders')]
    public function testAClassOfAPolicyFolderIsAPolicy(string $class): void
    {
        $this->assertTrue(is_a($class, Policy::class, true), $class.' is no policy');
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('classesOfThePolicyFolders')]
    public function testAPolicyIsFinalReadonly(string $class): void
    {
        $policy = new \ReflectionClass($class);

        $this->assertTrue($policy->isFinal() && $policy->isReadOnly(), $class.' is not final readonly');
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('classesOfThePolicyFolders')]
    public function testAPolicyDependsOnlyOnTheReadModelPortsOfItsContext(string $class): void
    {
        $this->assertSame([], array_values(array_filter(self::dependenciesOf($class), static fn (string $dependency): bool => !self::isAReadModelPortOf($class, $dependency))), $class.' depends on more than its context\'s read model ports');
    }

    /**
     * @return iterable<string, array{class-string}>
     */
    public static function classesOfThePolicyFolders(): iterable
    {
        foreach (PoliciesOfTheCore::classesOfTheFolders() as $class) {
            yield $class => [$class];
        }
    }

    /**
     * @param class-string $class
     *
     * @return list<string> the type of each parameter of its constructor
     */
    private static function dependenciesOf(string $class): array
    {
        $constructor = new \ReflectionClass($class)->getConstructor();

        return null === $constructor ? [] : array_map(static fn (\ReflectionParameter $parameter): string => (string) $parameter->getType(), $constructor->getParameters());
    }

    private static function isAReadModelPortOf(string $policy, string $dependency): bool
    {
        $context = explode('\\', $policy)[2];

        return interface_exists($dependency) && 1 === preg_match(sprintf(self::READ_MODEL_PORT, $context), $dependency);
    }
}
