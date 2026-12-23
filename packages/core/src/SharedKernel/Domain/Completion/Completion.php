<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Completion;

/**
 * ADR 0177.
 */
final readonly class Completion
{
    /**
     * @param list<string> $completed
     * @param list<string> $differing
     */
    public function __construct(public array $completed = [], public array $differing = [])
    {
    }

    public function with(string $field, ?string $noted, ?string $given): self
    {
        return match (true) {
            null === $given, $noted === $given => $this,
            null === $noted => new self([...$this->completed, $field], $this->differing),
            default => new self($this->completed, [...$this->differing, $field]),
        };
    }

    /**
     * This variant fills a field with several values, such as the links.
     */
    public function withSome(string $field, int $filled, int $left): self
    {
        return new self(
            0 < $filled ? [...$this->completed, $field] : $this->completed,
            0 < $left ? [...$this->differing, $field] : $this->differing,
        );
    }

    public function completes(string $field): bool
    {
        return in_array($field, $this->completed, true);
    }

    public function completesAnything(): bool
    {
        return [] !== $this->completed;
    }
}
