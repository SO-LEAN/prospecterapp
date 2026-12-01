<?php

declare(strict_types=1);

namespace App\Me\Controller;

use App\Me\Input\PlatformsInput;
use App\Me\MyPlatformsReader;
use App\Me\Resource\PlatformsResource;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemResource;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Accounts\Application\Platforms\ChangeMyPlatforms\ChangeMyPlatforms;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('My account')]
#[IsGranted('ROLE_USER')]
final readonly class ChangeMyPlatformsController
{
    public function __construct(
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private MyPlatformsReader $myPlatformsReader,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/me/platforms', name: 'api_me_change_platforms', methods: ['PATCH'])]
    #[OA\Patch(summary: 'Replace my prospecting platforms with the given addresses, in their order: add, order or remove them. Each address is kept once.')]
    #[OA\Response(response: 200, description: 'My platforms', content: new Model(type: PlatformsResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'The signed-in user is not a user', content: new Model(type: ProblemResource::class))]
    #[OA\Response(response: 422, description: 'An address is not a web page\'s', content: new Model(type: ProblemResource::class))]
    public function __invoke(#[MapRequestPayload] PlatformsInput $input, #[CurrentUser] User $user): JsonResponse
    {
        $this->commandBus->dispatch(new ChangeMyPlatforms(
            $user->memberId(),
            $input->platforms ?? throw new \LogicException('Validated platforms are a list'),
            $this->clock->now(),
        ));

        return $this->jsonResponses->of($this->myPlatformsReader->read($user->memberId()));
    }
}
