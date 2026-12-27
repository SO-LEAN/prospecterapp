<?php

declare(strict_types=1);

namespace Prospecter\PHPStan\EventStorming;

final readonly class Reached
{
    /**
     * @param list<string> $arguments
     */
    public function __construct(public string $class, public string $method, public bool $certain, public ?Arm $arm = null, public array $arguments = [])
    {
    }
}
