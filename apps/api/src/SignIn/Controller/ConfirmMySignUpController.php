<?php

declare(strict_types=1);

namespace App\SignIn\Controller;

use App\Shared\CommandBus;
use App\Shared\Resource\ProblemResource;
use App\SignIn\Input\SignUpCodeInput;
use App\SignIn\SignUpCodeRefused;
use App\SignIn\SignUps;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Accounts\Application\SignUp\ConfirmMySignUp\ConfirmMySignUp;
use Prospecter\Core\SharedKernel\Application\Exception\UseCaseRefused;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The person confirms their email with the code Cognito sent, without signing in. The firewall lets every call
 * through.
 */
#[OA\Tag('Sign-in')]
final readonly class ConfirmMySignUpController
{
    private const string UNKNOWN_SIGN_UP = 'unknownSignUp';

    public function __construct(private CommandBus $commandBus, private SignUps $signUps, private ClockInterface $clock)
    {
    }

    #[Route('/api/sign-ups/{id}/confirmation', name: 'api_sign_up_confirm', methods: ['POST'])]
    #[OA\Post(summary: 'Confirm a sign-up with the code Cognito emailed, without signing in. The sign-up then awaits its validation, and its person cannot sign in until then', security: [])]
    #[OA\Response(response: 204, description: 'The sign-up awaits its validation. An email that another confirmed user signs in with gets the same answer, and its sign-up stays unconfirmed')]
    #[OA\Response(response: 422, description: 'A missing code, a wrong one or a sign-up nobody made (`codeMismatch`), or an expired code (`codeExpired`)', content: new Model(type: ProblemResource::class))]
    public function __invoke(string $id, #[MapRequestPayload] SignUpCodeInput $input): Response
    {
        $email = $this->signUps->emailOf($id) ?? throw SignUpCodeRefused::mismatch();
        if (!$this->signUps->isTaken($email) && $this->signUps->confirm($id, $input->code)) {
            $this->signUps->disable($id);
            $this->awaitValidation($id);
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * A person who signed up on Cognito without the API has no sign-up to confirm: nothing awaits validation, and the
     * answer stays the same.
     */
    private function awaitValidation(string $id): void
    {
        try {
            $this->commandBus->dispatch(new ConfirmMySignUp($id, $this->clock->now()));
        } catch (UseCaseRefused $refusal) {
            if (self::UNKNOWN_SIGN_UP !== $refusal->reason) {
                throw $refusal;
            }
        }
    }
}
