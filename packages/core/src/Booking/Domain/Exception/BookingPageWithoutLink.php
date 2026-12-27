<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;

final class BookingPageWithoutLink extends NotPossibleInItsState
{
    public static function doesNotChangeIt(): self
    {
        return self::because('The booking page has no link to change yet');
    }
}
