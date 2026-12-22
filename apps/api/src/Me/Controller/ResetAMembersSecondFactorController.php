<?php

declare(strict_types=1);

namespace App\Me\Controller;

use App\Me\MyTeamComposition;
use App\Me\Resource\TeamResource;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Accounts\Application\Member\ResetAMembersSecondFactor\ResetAMembersSecondFactor;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * An administrator resets the second factor another member lost. Cognito forgets the member's authenticator app, and
 * the member adds a new one at their next sign-in.
 */
#[OA\Tag('My account')]
#[IsGranted('ROLE_USER')]
final readonly class ResetAMembersSecondFactorController
{
    public function __construct(
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private MyTeamComposition $myTeamComposition,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/me/team/members/{member}/second-factor', name: 'api_me_team_reset_second_factor', requirements: ['member' => Requirement::UUID], methods: ['DELETE'])]
    #[OA\Delete(summary: 'Reset the second factor a member of my account lost. They sign in with their password alone, then add a new one.')]
    #[OA\Response(response: 200, description: 'My team', content: new Model(type: TeamResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'I am not an administrator of my account (`administratorsOnly`)', content: new ProblemContent())]
    #[OA\Response(response: 404, description: 'No member of my account has this id, or they are removed (`unknownMember`)', content: new ProblemContent())]
    #[OA\Response(response: 409, description: 'The member never turned a second factor on, or it was already reset (`noSecondFactorToReset`)', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'I am the member: another administrator resets my second factor (`ownSecondFactorReset`)', content: new ProblemContent())]
    public function __invoke(string $member, #[CurrentUser] User $user): JsonResponse
    {
        $this->commandBus->dispatch(new ResetAMembersSecondFactor(administratorId: $user->memberId(), memberId: $member, executedAt: $this->clock->now()));

        return $this->jsonResponses->of($this->myTeamComposition->read($user->memberId()));
    }
}
