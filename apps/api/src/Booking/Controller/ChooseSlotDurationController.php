<?php

declare(strict_types=1);

namespace App\Booking\Controller;

use App\Booking\Input\SlotDurationInput;
use App\Booking\MyBookingPageReader;
use App\Booking\Resource\BookingPageResource;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemResource;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Booking\Application\BookingPage\ChooseSlotDuration\ChooseSlotDuration;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Booking')]
#[IsGranted('ROLE_USER')]
final readonly class ChooseSlotDurationController
{
    public function __construct(
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private MyBookingPageReader $myBookingPageReader,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/me/booking-page/slot-duration', name: 'api_booking_page_choose_slot_duration', methods: ['PATCH'])]
    #[OA\Patch(summary: 'Choose how long each slot of my page lasts: 15, 30 or 60 minutes. Each window must hold one slot')]
    #[OA\Response(response: 200, description: 'My booking page', content: new Model(type: BookingPageResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 422, description: 'A duration off the list, or a window shorter than a slot', content: new Model(type: ProblemResource::class))]
    public function __invoke(#[MapRequestPayload] SlotDurationInput $input, #[CurrentUser] User $user): JsonResponse
    {
        $this->commandBus->dispatch(new ChooseSlotDuration(
            memberId: $user->memberId(),
            minutes: $input->minutes ?? throw new \LogicException('A validated duration is given'),
            executedAt: $this->clock->now(),
        ));

        return $this->jsonResponses->of($this->myBookingPageReader->read($user->memberId()));
    }
}
