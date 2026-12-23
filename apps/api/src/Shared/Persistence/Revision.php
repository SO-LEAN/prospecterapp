<?php

declare(strict_types=1);

namespace App\Shared\Persistence;

use App\Shared\Typed;

/**
 * The aggregate does not know its revision, a persistence matter (ADR 0048, 0181). An item written before
 * revisions existed has none: it is at revision 0 until its next save.
 */
final class Revision
{
    public const string ATTRIBUTE = 'revision';
    public const int NONE = 0;

    /**
     * @param array<string, mixed>|null $item
     */
    public static function of(?array $item): int
    {
        return Typed::int($item[self::ATTRIBUTE] ?? self::NONE);
    }

    /**
     * @param array<string, mixed>|null $stored the item as the table keeps it, or null before the first save
     */
    public static function after(?array $stored): int
    {
        return self::of($stored) + 1;
    }
}
