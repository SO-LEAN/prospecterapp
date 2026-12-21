<?php

declare(strict_types=1);

final class Items
{
    public function first(mixed $items): int
    {
        /** @var list<int> $items */
        return $items[0];
    }
}
