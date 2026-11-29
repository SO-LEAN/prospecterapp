<?php

declare(strict_types=1);

namespace Prospecter\PHPStan\EventStorming;

/**
 * Everything the analysis read in the code: its classes and their calls.
 */
final readonly class Facts
{
    private const string SHARED_KERNEL = 'SharedKernel';

    /** @var array<string, ClassFacts> */
    private array $classes;

    /**
     * @param list<ClassFacts> $classes
     * @param list<Call>       $calls
     */
    public function __construct(array $classes, public array $calls)
    {
        $this->classes = array_column($classes, null, 'name');
    }

    /**
     * @param array<mixed> $collected the metadata of EventStormingFactsRule
     */
    public static function read(array $collected): self
    {
        return new self(
            array_map(
                static fn (array $class): ClassFacts => new ClassFacts(
                    self::text($class['name'] ?? null),
                    self::texts($class['interfaces'] ?? null),
                    array_values(array_map(self::texts(...), \is_array($class['parameters'] ?? null) ? $class['parameters'] : [])),
                    self::texts($class['returns'] ?? null),
                    true === ($class['mayReturnNothing'] ?? null),
                    self::texts($class['dependencies'] ?? null),
                    self::texts($class['roles'] ?? null),
                    self::texts($class['presents'] ?? null),
                    self::texts($class['routes'] ?? null),
                    self::textsByName($class['optionalParameters'] ?? null),
                    self::texts($class['outputPorts'] ?? null),
                    true === ($class['console'] ?? null),
                    self::texts($class['changes'] ?? null),
                    self::listsOfTextsByName($class['offers'] ?? null),
                    self::texts($class['holds'] ?? null),
                    self::texts($class['grants'] ?? null),
                    self::texts($class['parents'] ?? null),
                ),
                self::records($collected['classes'] ?? null),
            ),
            array_map(
                static fn (array $call): Call => new Call(self::text($call['caller'] ?? null), self::text($call['callerMethod'] ?? null), self::text($call['target'] ?? null), self::text($call['targetMethod'] ?? null), true === ($call['conditional'] ?? null), self::arm($call['arm'] ?? null), self::texts($call['returns'] ?? null), self::texts($call['arguments'] ?? null), self::texts($call['firstParameter'] ?? null)),
                self::records($collected['calls'] ?? null),
            ),
        );
    }

    /**
     * @return list<array<mixed>>
     */
    private static function records(mixed $records): array
    {
        return \is_array($records) ? array_values(array_filter($records, \is_array(...))) : [];
    }

    /**
     * @return list<string>
     */
    private static function texts(mixed $texts): array
    {
        return \is_array($texts) ? array_values(array_filter($texts, \is_string(...))) : [];
    }

    /**
     * @return array<string, string>
     */
    private static function textsByName(mixed $texts): array
    {
        return \is_array($texts) ? array_filter($texts, static fn (mixed $text, int|string $name): bool => \is_string($text) && \is_string($name), \ARRAY_FILTER_USE_BOTH) : [];
    }

    /**
     * @return array<string, list<string>>
     */
    private static function listsOfTextsByName(mixed $lists): array
    {
        $byName = [];
        foreach (\is_array($lists) ? $lists : [] as $name => $texts) {
            if (\is_string($name)) {
                $byName[$name] = self::texts($texts);
            }
        }

        return $byName;
    }

    private static function arm(mixed $arm): ?Arm
    {
        return \is_array($arm) && \is_int($arm['index'] ?? null) ? new Arm(self::text($arm['choice'] ?? null), $arm['index']) : null;
    }

    private static function text(mixed $text): string
    {
        return \is_string($text) ? $text : '';
    }

    /**
     * @return list<ClassFacts>
     */
    public function classes(): array
    {
        return array_values($this->classes);
    }

    /**
     * @return list<Call>
     */
    public function callsFrom(string $class, string $method): array
    {
        return array_values(array_filter($this->calls, static fn (Call $call): bool => $call->caller === $class && $call->callerMethod === $method));
    }

    /**
     * @return list<string> the contexts whose application handles a message, the shared kernel aside, sorted
     */
    public function contexts(): array
    {
        $contexts = array_unique(array_filter(array_map(
            static fn (ClassFacts $class): ?string => $class->handlesAMessage() ? new ClassName($class->name)->context() : null,
            $this->classes(),
        )));
        sort($contexts);

        return array_values(array_diff($contexts, [self::SHARED_KERNEL]));
    }

    public function find(string $class): ?ClassFacts
    {
        return $this->classes[$class] ?? null;
    }
}
