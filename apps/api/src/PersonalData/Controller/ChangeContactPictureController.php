<?php

declare(strict_types=1);

namespace App\PersonalData\Controller;

use App\Contacts\ContactComposition;
use App\Contacts\Resource\ContactResource;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\Images;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemResource;
use App\Shared\UploadedFileInfo;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\PersonalData\Application\Person\ChangePersonPicture\ChangePersonPicture;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapUploadedFile;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;

#[OA\Tag('Contacts')]
#[IsGranted('ROLE_PROSPECTOR')]
final readonly class ChangeContactPictureController
{
    public function __construct(
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private ContactComposition $contactComposition,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/contacts/{id}/picture', name: 'api_contacts_change_picture', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    #[OA\Post(summary: 'Send a contact\'s new picture (multipart, field "file"). The picture is personal data')]
    #[OA\Response(response: 200, description: 'The contact', content: new Model(type: ContactResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a prospector, or no right to manage personal data', content: new Model(type: ProblemResource::class))]
    #[OA\Response(response: 404, description: 'The contact is unknown or belongs to another account', content: new Model(type: ProblemResource::class))]
    #[OA\Response(response: 422, description: 'Invalid image', content: new Model(type: ProblemResource::class))]
    public function __invoke(string $id, #[MapUploadedFile([new Assert\Image(maxSize: Images::LARGEST_BYTES, mimeTypes: Images::TYPES)])] UploadedFile $file, #[CurrentUser] User $user): JsonResponse
    {
        $this->commandBus->dispatch(new ChangePersonPicture(readerId: $user->memberId(), id: $id, picture: new UploadedFileInfo($file), executedAt: $this->clock->now()));

        return $this->jsonResponses->of($this->contactComposition->read($user->memberId(), $id));
    }
}
