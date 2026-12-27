<?php

declare(strict_types=1);

namespace App\Contacts\Controller;

use App\Contacts\Input\TransferInput;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\Resource\ProblemContent;
use OpenApi\Attributes as OA;
use Prospecter\Core\Prospecting\Application\Contact\TransferContact\TransferContact;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Contacts')]
#[IsGranted('ROLE_PROSPECTOR')]
final readonly class TransferContactController
{
    public function __construct(
        private CommandBus $commandBus,
        private ClockInterface $clock,
    ) {
    }

    #[Route('/api/contacts/{id}/transfers', name: 'api_contacts_transfer', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    #[OA\Post(summary: 'Transfer a contact to attach that I hold to a colleague of my account. The colleague holds them from then on, with the to-dos still to do. The exchanges I planned with them stay mine')]
    #[OA\Response(response: 204, description: 'The colleague holds the contact')]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a prospector, or a contact another member holds', content: new ProblemContent())]
    #[OA\Response(response: 404, description: 'Unknown colleague', content: new ProblemContent())]
    #[OA\Response(response: 409, description: 'A contact attached to an organization: it belongs to the whole account', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'No colleague given, or a colleague of another account', content: new ProblemContent())]
    public function __invoke(string $id, #[MapRequestPayload] TransferInput $input, #[CurrentUser] User $user): Response
    {
        $this->commandBus->dispatch(new TransferContact(
            prospectorId: $user->memberId(),
            contactId: $id,
            colleagueId: (string) $input->colleagueId,
            executedAt: $this->clock->now(),
        ));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
