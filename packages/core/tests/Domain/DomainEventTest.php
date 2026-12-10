<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Identity\Uuid;

/**
 * Every domain event says in which account and when it happened. It names the member who did it, and nobody when its
 * constructor takes no member: a reaction of the system, a schedule or the operations (ADR 0231).
 */
final class DomainEventTest extends TestCase
{
    private const string ACCOUNT = '0190a1c0-0000-7000-8000-000000000001';
    private const string MEMBER = '0190a1c0-0000-7000-8000-000000000002';
    private const string IDENTITY = '0190a1c0-0000-7000-8000-000000000003';
    private const string MOMENT = '2026-11-28 10:00';

    /**
     * @param class-string<DomainEvent> $class
     */
    #[DataProvider('events')]
    public function testAnEventSaysItsAccountItsMemberAndItsMoment(string $class): void
    {
        $event = new $class(...$this->argumentsOf($class));

        $this->assertEquals(
            [new AccountId(self::ACCOUNT), $this->takesAMember($class) ? new MemberId(self::MEMBER) : null, new \DateTimeImmutable(self::MOMENT)],
            [$event->accountId, $event->by, $event->occurredAt],
        );
    }

    /**
     * @return iterable<string, array{class-string<DomainEvent>}>
     */
    public static function events(): iterable
    {
        $root = dirname(__DIR__, 2).'/src/';

        foreach (glob($root.'*/Domain/Event/*.php') ?: [] as $file) {
            $class = 'Prospecter\\Core\\'.str_replace(['/', '.php'], ['\\', ''], substr($file, strlen($root)));

            if (is_subclass_of($class, DomainEvent::class) && !new \ReflectionClass($class)->isAbstract()) {
                yield $class => [$class];
            }
        }
    }

    /**
     * @param class-string<DomainEvent> $class
     *
     * @return array<string, mixed>
     */
    private function argumentsOf(string $class): array
    {
        $arguments = [];

        foreach ($this->parametersOf($class) as $parameter) {
            $arguments[$parameter->name] = match ($parameter->name) {
                'accountId' => new AccountId(self::ACCOUNT),
                'by' => new MemberId(self::MEMBER),
                'occurredAt' => new \DateTimeImmutable(self::MOMENT),
                default => self::sampleOf($parameter),
            };
        }

        return $arguments;
    }

    /**
     * @param class-string<DomainEvent> $class
     */
    private function takesAMember(string $class): bool
    {
        return array_any($this->parametersOf($class), static fn (\ReflectionParameter $parameter): bool => 'by' === $parameter->name);
    }

    /**
     * @param class-string<DomainEvent> $class
     *
     * @return list<\ReflectionParameter>
     */
    private function parametersOf(string $class): array
    {
        return new \ReflectionMethod($class, '__construct')->getParameters();
    }

    private static function sampleOf(\ReflectionParameter $parameter): mixed
    {
        $type = $parameter->getType();
        $name = $type instanceof \ReflectionNamedType ? $type->getName() : 'mixed';

        return match (true) {
            is_a($name, Uuid::class, true) => new $name(self::IDENTITY),
            is_a($name, \UnitEnum::class, true) => $name::cases()[0],
            \DateTimeImmutable::class === $name => new \DateTimeImmutable(self::MOMENT),
            'string' === $name => 'sample',
            'int' === $name => 1,
            'bool' === $name => true,
            'array' === $name => [],
            default => null,
        };
    }
}
