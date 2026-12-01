<?php

declare(strict_types=1);

namespace App\Accounts\Persistence;

use App\Shared\Persistence\Hydrator;
use App\Shared\Typed;
use Prospecter\Core\Accounts\Domain\Model\Platform;
use Prospecter\Core\Accounts\Domain\Model\Platforms;

/**
 * A member's prospecting platforms in the member's document: their addresses, in the member's order. A member
 * written before the platforms existed has none.
 */
final class PlatformsDocument
{
    /**
     * @return list<string>
     */
    public static function of(Platforms $platforms): array
    {
        return $platforms->addresses();
    }

    public static function restore(mixed $document): Platforms
    {
        return Hydrator::restore(Platforms::class, [
            'platforms' => array_map(
                static fn (string $address): Platform => Hydrator::restore(Platform::class, ['address' => $address]),
                null === $document ? [] : Typed::strings($document),
            ),
        ]);
    }
}
