<?php

declare(strict_types=1);

return static function (): int {
    // Google refuses an event over 2,500 attendees,
    // so the invitation splits them.
    return 2500;
};
