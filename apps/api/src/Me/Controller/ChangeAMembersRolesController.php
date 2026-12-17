<?php

declare(strict_types=1);

namespace App\Me\Controller;

use App\Me\Input\MemberRolesInput;
use App\Me\MyTeamComposition;
use App\Me\Resource\TeamResource;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Accounts\Application\Member\ChangeAMembersRoles\ChangeAMembersRoles;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * An administrator changes the roles a member of their account works with. The core decides who may (ADR 0193).
 */
#[OA\Tag('My account')]
#[IsGranted('ROLE_USER')]
final readonly class ChangeAMembersRolesController
{
    public function __construct(
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private MyTeamComposition $myTeamComposition,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/me/team/members/{member}/roles', name: 'api_me_team_change_member_roles', requirements: ['member' => Requirement::UUID], methods: ['PATCH'])]
    #[OA\Patch(summary: 'Change the roles a member of my account works with.')]
    #[OA\Response(response: 200, description: 'My team, with the member\'s new roles', content: new Model(type: TeamResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'I am not an administrator of my account (`administratorsOnly`)', content: new ProblemContent())]
    #[OA\Response(response: 404, description: 'No member of my account has this id (`unknownMember`)', content: new ProblemContent())]
    #[OA\Response(response: 409, description: 'Another role change in my account was written meanwhile (`changedMeanwhile`)', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'A role the API does not name, no role (`memberWithoutRole`), or the account would have no administrator left (`lastAdministrator`)', content: new ProblemContent())]
    public function __invoke(string $member, #[MapRequestPayload] MemberRolesInput $input, #[CurrentUser] User $user): JsonResponse
    {
        $this->commandBus->dispatch(new ChangeAMembersRoles(administratorId: $user->memberId(), memberId: $member, roles: $input->coreRoles(), executedAt: $this->clock->now()));

        return $this->jsonResponses->of($this->myTeamComposition->read($user->memberId()));
    }
}
