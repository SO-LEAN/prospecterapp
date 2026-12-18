<?php

declare(strict_types=1);

namespace App\Me\Controller;

use App\Me\MyTeamComposition;
use App\Me\Resource\TeamResource;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use App\SignIn\Credentials;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Accounts\Application\Member\RemoveAMember\RemoveAMember;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * An administrator removes a member from their account (ADR 0075). The core removes them, then Cognito stops their
 * sign-in.
 */
#[OA\Tag('My account')]
#[IsGranted('ROLE_USER')]
final readonly class RemoveAMemberController
{
    public function __construct(
        private CommandBus $commandBus,
        private Credentials $credentials,
        private ClockInterface $clock,
        private MyTeamComposition $myTeamComposition,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/me/team/members/{member}', name: 'api_me_team_remove_member', requirements: ['member' => Requirement::UUID], methods: ['DELETE'])]
    #[OA\Delete(summary: 'Remove a member from my account. They no longer sign in. What they did stays, under their name.')]
    #[OA\Response(response: 200, description: 'My team, without the member', content: new Model(type: TeamResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'I am not an administrator of my account (`administratorsOnly`)', content: new ProblemContent())]
    #[OA\Response(response: 404, description: 'No member of my account has this id, or they are removed already (`unknownMember`)', content: new ProblemContent())]
    #[OA\Response(response: 409, description: 'Another role change in my account was written meanwhile (`changedMeanwhile`)', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'I am the member (`ownRemoval`)', content: new ProblemContent())]
    public function __invoke(string $member, #[CurrentUser] User $user): JsonResponse
    {
        $this->commandBus->dispatch(new RemoveAMember(administratorId: $user->memberId(), memberId: $member, executedAt: $this->clock->now()));
        $this->credentials->revoke($member);

        return $this->jsonResponses->of($this->myTeamComposition->read($user->memberId()));
    }
}
