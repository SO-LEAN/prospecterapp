<?php

declare(strict_types=1);

namespace App\Me\Controller;

use App\Me\MemberRemovalComposition;
use App\Me\Resource\MemberRemovalResource;
use App\Security\User;
use App\Shared\JsonResponses;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * An administrator reads what a member still has in progress before removing them (ADR 0075).
 */
#[OA\Tag('My account')]
#[IsGranted('ROLE_USER')]
final readonly class ViewAMembersRemovalController
{
    public function __construct(
        private MemberRemovalComposition $memberRemovalComposition,
        private ClockInterface $clock,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/me/team/members/{member}/removal', name: 'api_me_team_member_removal', requirements: ['member' => Requirement::UUID], methods: ['GET'])]
    #[OA\Get(summary: 'Read what a member of my account still has in progress, before removing them.')]
    #[OA\Response(response: 200, description: 'Their upcoming exchanges and open to-dos, counted', content: new Model(type: MemberRemovalResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'I may not remove them: I am no administrator, they are me, or no member of my account has this id (`roleNotAllowed`)')]
    public function __invoke(string $member, #[CurrentUser] User $user): JsonResponse
    {
        return $this->jsonResponses->of($this->memberRemovalComposition->read($user->memberId(), $user->accountId(), $member, $this->clock->now()));
    }
}
