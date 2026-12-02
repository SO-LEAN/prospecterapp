<?php

declare(strict_types=1);

namespace Tests\App\Base;

use App\Shared\CommandBus;

/**
 * A controller sends a command when the command bus is injected in it.
 */
final readonly class SendsACommand
{
    public static function controller(mixed $controller): bool
    {
        if (!\is_string($controller) || !str_starts_with($controller, 'App\\') || !class_exists($controller)) {
            return false;
        }

        return array_any(
            new \ReflectionClass($controller)->getConstructor()?->getParameters() ?? [],
            static fn (\ReflectionParameter $parameter): bool => $parameter->getType() instanceof \ReflectionNamedType && CommandBus::class === $parameter->getType()->getName(),
        );
    }
}
