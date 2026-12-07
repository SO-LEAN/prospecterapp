<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\PublicLink\ConsultPublicBookingCard;

use Prospecter\Core\Booking\Application\PublicLink\PublicBookingCard;

/**
 * Keeps the answer as it is, for a client that reads it rather than shows it (ADR 0085).
 */
final class KeptPublicBookingCard implements ConsultPublicBookingCardOutput
{
    public private(set) ?PublicBookingCard $card = null;

    public function present(PublicBookingCard $card): void
    {
        $this->card = $card;
    }
}
