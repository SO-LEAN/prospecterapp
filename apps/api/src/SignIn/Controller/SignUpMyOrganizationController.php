<?php

declare(strict_types=1);

namespace App\SignIn\Controller;

use App\Shared\CommandBus;
use App\Shared\Identities;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemResource;
use App\SignIn\Input\SignUpInput;
use App\SignIn\Resource\SignUpResource;
use App\SignIn\SignUps;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Accounts\Application\SignUp\SignUpMyOrganization\SignUpMyOrganization;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Anyone signs their organization up without signing in. The firewall lets every call through.
 */
#[OA\Tag('Sign-in')]
final readonly class SignUpMyOrganizationController
{
    public function __construct(
        private CommandBus $commandBus,
        private SignUps $signUps,
        private Identities $identities,
        private ClockInterface $clock,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/sign-ups', name: 'api_sign_up', methods: ['POST'])]
    #[OA\Post(summary: 'Sign an organization up, without signing in. Cognito emails a code to the person, who confirms their sign-up with it. An email already known gets the same answer, and nothing is created', security: [])]
    #[OA\Response(response: 202, description: 'The sign-up, which waits for its confirmation', content: new Model(type: SignUpResource::class))]
    #[OA\Response(response: 422, description: 'An organization without its corporate name (`signUpWithoutCorporateName`), an invalid email, or a password too short', content: new Model(type: ProblemResource::class))]
    public function __invoke(#[MapRequestPayload] SignUpInput $input): JsonResponse
    {
        $id = $this->identities->next();
        if (!$this->signUps->isTaken($input->email)) {
            $this->commandBus->dispatch(new SignUpMyOrganization(id: $id, accountId: $this->identities->next(), corporateName: $input->corporateName, form: $input->form, executedAt: $this->clock->now()));
            $this->signUps->signUp($id, $input->email, $input->password);
        }

        return $this->jsonResponses->of(new SignUpResource($id), Response::HTTP_ACCEPTED);
    }
}
