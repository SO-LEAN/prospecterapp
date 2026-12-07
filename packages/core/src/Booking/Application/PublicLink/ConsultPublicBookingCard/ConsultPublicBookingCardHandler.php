<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\PublicLink\ConsultPublicBookingCard;

use Prospecter\Core\Booking\Application\Port\PublicBookingPageRetriever;
use Prospecter\Core\Booking\Application\PublicLink\PublicBookingCard;
use Prospecter\Core\Booking\Application\PublicLink\PublicHost;
use Prospecter\Core\Booking\Domain\Service\HostIdentities;
use Prospecter\Core\Booking\Domain\Service\LinkAvailability;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Follows the public page's rules on who a link may name, without reading the host's agenda: a card shows no slot.
 */
final readonly class ConsultPublicBookingCardHandler implements QueryHandler
{
    public function __construct(
        private PublicBookingPageRetriever $pages,
        private LinkAvailability $links,
        private HostIdentities $hosts,
    ) {
    }

    public function __invoke(ConsultPublicBookingCard $query, ConsultPublicBookingCardOutput $output): void
    {
        $schedule = $this->pages->byCode($query->code);
        if (null === $schedule || !$this->links->offersSlots($schedule->open, new MemberId($schedule->host))) {
            $output->present(PublicBookingCard::unavailable());

            return;
        }

        $output->present(new PublicBookingCard(true, $this->hostOf(new MemberId($schedule->host)), $schedule->channels, $schedule->slotMinutes));
    }

    private function hostOf(MemberId $host): PublicHost
    {
        $identity = $this->hosts->identityOf($host);

        return new PublicHost($identity->firstName, $identity->lastName, $identity->pictureUrl, $identity->organization, $identity->organizationLogoUrl);
    }
}
