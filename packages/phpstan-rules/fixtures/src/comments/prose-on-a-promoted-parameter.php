<?php

declare(strict_types=1);

final readonly class Slot
{
    public function __construct(
        /** The slot's start, in minutes. */
        public int $start,
    ) {
    }
}
