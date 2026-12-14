<?php

declare(strict_types=1);

namespace App\SignIn\Controller;

use App\Shared\CommandBus;
use App\Shared\Identities;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use App\SignIn\Input\SignUpInput;
use App\SignIn\RefusedSignUps;
use App\SignIn\Resource\SignUpResource;
use App\SignIn\SignUps;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Accounts\Application\SignUp\SignUpAgain\SignUpAgain;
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
        private RefusedSignUps $refusedSignUps,
        private Identities $identities,
        private ClockInterface $clock,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/sign-ups', name: 'api_sign_up', methods: ['POST'])]
    #[OA\Post(summary: 'Sign an organization up, without signing in. Cognito emails a code to the person, who confirms their sign-up with it. A person whose sign-up was refused signs up again under the same sign-up. Any other email already known gets the same answer, and nothing is created', security: [])]
    #[OA\Response(response: 202, description: 'The sign-up, which waits for its confirmation', content: new Model(type: SignUpResource::class))]
    #[OA\Response(response: 422, description: 'An organization without its corporate name (`signUpWithoutCorporateName`), an invalid email, or a password too short', content: new ProblemContent())]
    public function __invoke(#[MapRequestPayload] SignUpInput $input): JsonResponse
    {
        $holder = $this->signUps->confirmedUserWith($input->email);

        return $this->jsonResponses->of(new SignUpResource(match (true) {
            null === $holder => $this->signUp($input),
            $this->refusedSignUps->isRefused($holder) => $this->signUpAgain($holder, $input),
            default => $this->identities->next(),
        }), Response::HTTP_ACCEPTED);
    }

    private function signUp(SignUpInput $input): string
    {
        $id = $this->identities->next();
        $this->commandBus->dispatch(new SignUpMyOrganization(id: $id, accountId: $this->identities->next(), corporateName: $input->corporateName, form: $input->form, executedAt: $this->clock->now()));
        $this->signUps->signUp($id, $input->email, $input->password);

        return $id;
    }

    /**
     * The person whose sign-up was refused signs up again under the same sign-up (ADR 0262).
     */
    private function signUpAgain(string $refused, SignUpInput $input): string
    {
        $this->commandBus->dispatch(new SignUpAgain(id: $refused, corporateName: $input->corporateName, form: $input->form, executedAt: $this->clock->now()));
        $this->signUps->signUpAgain($refused, $input->email, $input->password);

        return $refused;
    }
}
