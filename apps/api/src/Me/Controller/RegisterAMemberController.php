<?php

declare(strict_types=1);

namespace App\Me\Controller;

use App\Me\Input\MemberInvitationInput;
use App\Me\MyTeamComposition;
use App\Me\Resource\TeamResource;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\Identities;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use App\SignIn\Credentials;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Accounts\Application\Member\RegisterAMember\RegisterAMember;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * An administrator invites a member into their account (ADR 0075). Cognito keeps the email a newcomer will sign in
 * with, then the core registers the newcomer, or brings back the removed member who signs in with it. Cognito then
 * lets the member sign in again and emails them a code to choose their password, as for a forgotten one.
 */
#[OA\Tag('My account')]
#[IsGranted('ROLE_USER')]
final readonly class RegisterAMemberController
{
    public function __construct(
        private CommandBus $commandBus,
        private Credentials $credentials,
        private Identities $identities,
        private ClockInterface $clock,
        private MyTeamComposition $myTeamComposition,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/me/team/members', name: 'api_me_team_register_member', methods: ['POST'])]
    #[OA\Post(summary: 'Invite a member into my account. They sign in with the given email, once they have chosen their password with the code Cognito emails them.')]
    #[OA\Response(response: 201, description: 'My team, with the member invited', content: new Model(type: TeamResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'I am not an administrator of my account (`administratorsOnly`)', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'A missing or invalid email, an email that a member already signs in with (`loginEmailTaken`), a role the API does not name, or no role (`memberWithoutRole`)', content: new ProblemContent())]
    public function __invoke(#[MapRequestPayload] MemberInvitationInput $input, #[CurrentUser] User $user): JsonResponse
    {
        $member = new RegisterAMember(administratorId: $user->memberId(), id: $this->identities->next(), profileId: $this->identities->next(), loginEmail: $input->email, roles: $input->coreRoles(), executedAt: $this->clock->now());
        $holder = $this->credentials->memberSigningInWith($input->email);

        if (null === $holder) {
            $this->registerANewcomer($member);
        } else {
            $this->commandBus->dispatch($member);
        }

        $this->invite($holder ?? $member->id);

        return $this->jsonResponses->of($this->myTeamComposition->read($user->memberId()), Response::HTTP_CREATED);
    }

    /**
     * The newcomer's credentials exist before the core registers them, so that PersonalData starts their profile with
     * their login email. A refused registration withdraws them.
     */
    private function registerANewcomer(RegisterAMember $member): void
    {
        $this->credentials->prepareTheInvitation($member->id, $member->loginEmail);

        try {
            $this->commandBus->dispatch($member);
        } catch (\Throwable $refusal) {
            $this->credentials->withdraw($member->id);

            throw $refusal;
        }
    }

    /**
     * A member brought back signs in again. Each invited member chooses their password with the code emailed.
     */
    private function invite(string $memberId): void
    {
        $this->credentials->letSignInAgain($memberId);
        $this->credentials->sendTheInvitation($memberId);
    }
}
