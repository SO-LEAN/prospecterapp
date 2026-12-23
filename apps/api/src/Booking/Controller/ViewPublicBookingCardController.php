<?php

declare(strict_types=1);

namespace App\Booking\Controller;

use App\Booking\PublicBookingCardComposition;
use App\Booking\PublicBookingRoutes;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

final readonly class ViewPublicBookingCardController
{
    /**
     * The platforms keep a preview for days. A card kept 5 minutes still follows a closed page soon.
     */
    private const int KEPT_SECONDS = 300;
    private const string HTML = 'text/html; charset=UTF-8';

    public function __construct(
        private PublicBookingCardComposition $publicBookingCardComposition,
        private Environment $twig,
    ) {
    }

    #[Route('/booking/{code}', name: 'public_booking_card', defaults: [PublicBookingRoutes::LIMITED_BY_ITS_CODE => true], methods: ['GET'])]
    public function __invoke(string $code): Response
    {
        return new Response($this->twig->render('booking/link-preview.html.twig', ['preview' => $this->publicBookingCardComposition->read($code)]), Response::HTTP_OK, ['Content-Type' => self::HTML])->setPublic()->setMaxAge(self::KEPT_SECONDS);
    }
}
