<?php

declare(strict_types=1);

namespace App\Booking\Controller;

use App\Booking\BookingCards;
use App\Booking\LinkPreviewPresenter;
use App\Booking\PublicBookingRoutes;
use Prospecter\Core\Booking\Application\PublicLink\ConsultPublicBookingCard\ConsultPublicBookingCard;
use Prospecter\Core\Booking\Application\PublicLink\PublicBookingCard;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/**
 * The page a link preview robot reads on a booking page's public link: its Open Graph and Twitter tags, and the link.
 * The front's CloudFront Function sends the robots here on the link's own path; a browser gets the SPA. It is the
 * API's only HTML page, outside the contract. Anyone reads it without signing in, and the firewall lets it through.
 */
final readonly class ConsultPublicBookingCardController
{
    /**
     * The platforms keep a preview for days. A card kept 5 minutes still follows a closed page soon.
     */
    private const int KEPT_SECONDS = 300;
    private const string HTML = 'text/html; charset=UTF-8';

    public function __construct(
        #[Target]
        private QueryHandler $consultPublicBookingCard,
        private BookingCards $bookingCards,
        private Environment $twig,
        #[Autowire(env: 'APP_SPA_URL')]
        private string $spaUrl,
    ) {
    }

    #[Route('/booking/{code}', name: 'public_booking_card', defaults: [PublicBookingRoutes::LIMITED_BY_ITS_CODE => true], methods: ['GET'])]
    public function __invoke(string $code): Response
    {
        $presenter = new LinkPreviewPresenter($this->bookingCards, $this->spaUrl, '/booking/'.rawurlencode($code));
        if (PublicBookingRoutes::isOversized($code)) {
            $presenter->present(PublicBookingCard::unavailable());
        } else {
            $this->consultPublicBookingCard->__invoke(new ConsultPublicBookingCard($code), $presenter);
        }

        return new Response($this->twig->render('booking/link-preview.html.twig', ['preview' => $presenter->resource]), Response::HTTP_OK, ['Content-Type' => self::HTML])->setPublic()->setMaxAge(self::KEPT_SECONDS);
    }
}
