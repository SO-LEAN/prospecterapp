<?php

declare(strict_types=1);

namespace App\Me\Controller;

use App\Me\Input\LanguageInput;
use App\Me\MyAccountComposition;
use App\Me\Resource\AccountResource;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Accounts\Application\Member\ChangeMyLanguage\ChangeMyLanguage;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('My account')]
#[IsGranted('ROLE_USER')]
final readonly class ChangeMyLanguageController
{
    public function __construct(
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private MyAccountComposition $myAccountComposition,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/me/language', name: 'api_me_change_language', methods: ['PUT'])]
    #[OA\Put(summary: 'Choose the language I use Prospecter in, on every device')]
    #[OA\Response(response: 200, description: 'My account', content: new Model(type: AccountResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'The signed-in user is not a user', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'A language other than French or English (reason languageNotOffered)', content: new ProblemContent())]
    public function __invoke(#[MapRequestPayload] LanguageInput $input, #[CurrentUser] User $user): JsonResponse
    {
        $this->commandBus->dispatch(new ChangeMyLanguage(
            $user->memberId(),
            $input->language ?? throw new \LogicException('A validated language is given'),
            $this->clock->now(),
        ));

        return $this->jsonResponses->of($this->myAccountComposition->read($user->memberId()));
    }
}
