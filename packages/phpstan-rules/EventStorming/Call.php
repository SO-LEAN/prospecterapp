<?php

declare(strict_types=1);

namespace Prospecter\PHPStan\EventStorming;

final readonly class Call
{
    public const string CREATION = '__construct';

    /**
     * @param list<string> $returns
     * @param list<string> $arguments
     * @param list<string> $firstParameter
     */
    public function __construct(
        public string $caller,
        public string $callerMethod,
        public string $target,
        public string $targetMethod,
        public bool $conditional = false,
        public ?Arm $arm = null,
        public array $returns = [],
        public array $arguments = [],
        public array $firstParameter = [],
    ) {
    }

    public function isCreation(): bool
    {
        return self::CREATION === $this->targetMethod;
    }
}
