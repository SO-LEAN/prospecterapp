<?php

declare(strict_types=1);

final class Attendees
{
    public function batches(): int
    {
        // Google refuses an event over 2,500 attendees,
        // so the invitation splits them.
        return 2500;
    }
}
