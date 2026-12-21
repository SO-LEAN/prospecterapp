<?php

declare(strict_types=1);

namespace App\Booking;

use App\Booking\Resource\LinkPreviewResource;
use Prospecter\Core\Booking\Application\PublicLink\PublicBookingCard;
use Prospecter\Core\Booking\Application\PublicLink\ViewPublicBookingCard\KeptPublicBookingCard;
use Prospecter\Core\Booking\Application\PublicLink\ViewPublicBookingCard\ViewPublicBookingCard;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * The preview card of a public booking link (ADR 0217): Booking says whether the link offers slots, and how, and names
 * its host by their id. `PublicHostComposition` says who the host is.
 */
final readonly class PublicBookingCardComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $viewPublicBookingCard,
        private PublicHostComposition $hosts,
        private LinkPreviewResourceFactory $linkPreviewResourceFactory,
    ) {
    }

    public function read(string $code): LinkPreviewResource
    {
        $card = $this->cardOf($code);

        return $this->linkPreviewResourceFactory->create($code, $card, null === $card->hostId ? null : $this->hosts->of($card->hostId));
    }

    private function cardOf(string $code): PublicBookingCard
    {
        if (PublicBookingRoutes::isOversized($code)) {
            return PublicBookingCard::unavailable();
        }

        $kept = new KeptPublicBookingCard();
        $this->viewPublicBookingCard->__invoke(new ViewPublicBookingCard($code), $kept);

        return $kept->card ?? throw new \LogicException('The card was not presented');
    }
}
