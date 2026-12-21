<?php

declare(strict_types=1);

final class Split
{
    public function size(): int
    {
        // Google refuses an event over 2,500 attendees.

        return 2500;
    }
}
