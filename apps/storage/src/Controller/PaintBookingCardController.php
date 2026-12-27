<?php

declare(strict_types=1);

namespace App\Controller;

use App\BookingCard;
use App\BookingCards;
use App\InternalCaller;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

final readonly class PaintBookingCardController
{
    public function __construct(private InternalCaller $caller, private BookingCards $bookingCards)
    {
    }

    #[Route('/booking-cards', name: 'paint_booking_card', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $this->caller->ensure($request);

        return new JsonResponse(['url' => $this->bookingCards->urlOf($this->cardIn($request))], Response::HTTP_CREATED);
    }

    private function cardIn(Request $request): BookingCard
    {
        try {
            return BookingCard::fromJson($request->getContent());
        } catch (\UnexpectedValueException $failure) {
            throw new BadRequestHttpException('A booking card is expected: name, initials, organization, duration, channels, pictureUrl, logoUrl.', $failure);
        }
    }
}
