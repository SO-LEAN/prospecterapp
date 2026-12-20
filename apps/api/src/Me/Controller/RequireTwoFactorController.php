<?php

declare(strict_types=1);

namespace App\Me\Controller;

use App\Me\Input\TwoFactorRequirementInput;
use App\Me\MyAccountComposition;
use App\Me\Resource\AccountResource;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Accounts\Application\Account\RequireTwoFactor\RequireTwoFactor;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('My account')]
#[IsGranted('ROLE_USER')]
final readonly class RequireTwoFactorController
{
    public function __construct(
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private MyAccountComposition $myAccountComposition,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/me/two-factor-requirement', name: 'api_me_require_two_factor', methods: ['PUT'])]
    #[OA\Put(summary: 'Require every member of my account to sign in with a second factor, or let them sign in with their password alone again')]
    #[OA\Response(response: 200, description: 'My account', content: new Model(type: AccountResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'I am not an administrator of my account (`administratorsOnly`)', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'The body does not say whether it is required', content: new ProblemContent())]
    public function __invoke(#[MapRequestPayload] TwoFactorRequirementInput $input, #[CurrentUser] User $user): JsonResponse
    {
        $this->commandBus->dispatch(new RequireTwoFactor(
            memberId: $user->memberId(),
            required: $input->required ?? throw new \LogicException('A validated requirement is either on or off'),
            executedAt: $this->clock->now(),
        ));

        return $this->jsonResponses->of($this->myAccountComposition->read($user->memberId()));
    }
}
