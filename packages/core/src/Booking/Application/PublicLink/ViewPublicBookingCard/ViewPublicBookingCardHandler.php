<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\PublicLink\ViewPublicBookingCard;

use Prospecter\Core\Booking\Application\Port\PublicBookingPageRetriever;
use Prospecter\Core\Booking\Application\PublicLink\PublicBookingCard;
use Prospecter\Core\Booking\Domain\Service\LinkAvailability;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Follows the public page's rules on who a link may name, without reading the host's agenda: a card shows no slot.
 */
final readonly class ViewPublicBookingCardHandler implements QueryHandler
{
    public function __construct(
        private PublicBookingPageRetriever $pages,
        private LinkAvailability $links,
    ) {
    }

    public function __invoke(ViewPublicBookingCard $query, ViewPublicBookingCardOutput $output): void
    {
        $schedule = $this->pages->byCode($query->code);
        if (null === $schedule || !$this->links->offersSlots($schedule->open, new MemberId($schedule->host))) {
            $output->present(PublicBookingCard::unavailable());

            return;
        }

        $output->present(new PublicBookingCard(true, $schedule->host, $schedule->channels, $schedule->slotMinutes));
    }
}
