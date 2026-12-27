<?php

declare(strict_types=1);

namespace Prospecter\PHPStan;

use PHPStan\Reflection\PropertyReflection;
use PHPStan\Rules\Properties\ReadWritePropertiesExtension;

/**
 * An aggregate keeps the state that its rules do not read: its repository and its retrievers read it by reflection
 * (ADR 0028, 0048, 0088).
 */
final class AggregateStateIsReadByItsRepository implements ReadWritePropertiesExtension
{
    private const string AGGREGATE = 'Prospecter\\Core\\SharedKernel\\Domain\\Event\\ReleasesEvents';

    public function isAlwaysRead(PropertyReflection $property, string $propertyName): bool
    {
        return $property->getDeclaringClass()->implementsInterface(self::AGGREGATE);
    }

    public function isAlwaysWritten(PropertyReflection $property, string $propertyName): bool
    {
        return false;
    }

    public function isInitialized(PropertyReflection $property, string $propertyName): bool
    {
        return false;
    }
}
