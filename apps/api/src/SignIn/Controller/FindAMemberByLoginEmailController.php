<?php

declare(strict_types=1);

namespace App\SignIn\Controller;

use App\Security\User;
use App\Shared\JsonResponses;
use App\Shared\Links;
use App\Shared\Resource\ProblemContent;
use App\Shared\Resource\ProblemResource;
use App\SignIn\Input\MemberLookupQuery;
use App\SignIn\Members;
use App\SignIn\Resource\FoundMemberLinksResource;
use App\SignIn\Resource\FoundMemberResource;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Sign-in')]
#[IsGranted(User::SUPER_ADMIN)]
final readonly class FindAMemberByLoginEmailController
{
    /** Named the way a domain refusal would be (ADR 0073). */
    private const string UNKNOWN = 'unknownLoginEmail';

    public function __construct(private Members $members, private Links $links, private JsonResponses $jsonResponses)
    {
    }

    #[Route('/api/members', name: 'api_members_find', methods: ['GET'])]
    #[OA\Get(summary: 'Find the member who signs in with an email, to take their place (super administrator)')]
    #[OA\Response(response: 200, description: 'The member found', content: new Model(type: FoundMemberResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a super administrator', content: new ProblemContent())]
    #[OA\Response(response: 404, description: 'No member signs in with this email', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'Missing or invalid email', content: new ProblemContent())]
    public function __invoke(#[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY)] MemberLookupQuery $query = new MemberLookupQuery()): JsonResponse
    {
        $member = $this->members->signingInWith($query->loginEmail);

        return null === $member
            ? $this->jsonResponses->of(new ProblemResource('Not Found', Response::HTTP_NOT_FOUND, 'No member signs in with this email.', reason: self::UNKNOWN), Response::HTTP_NOT_FOUND, ['Content-Type' => 'application/problem+json'])
            : $this->jsonResponses->of(new FoundMemberResource($member, new FoundMemberLinksResource($this->links->to('api_members_find', ['loginEmail' => $query->loginEmail]))));
    }
}
