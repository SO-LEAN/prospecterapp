<?php

declare(strict_types=1);

namespace App\Prospecting\Controller;

use App\Prospecting\Input\WhoToFollowUpQuery;
use App\Prospecting\Presenter\WhoToFollowUpPresenter;
use App\Prospecting\Resource\WhoToFollowUpResource;
use App\Security\User;
use App\Shared\JsonResponses;
use App\Shared\Links;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Prospecting\Application\Organization\ViewWhoToFollowUp\ViewWhoToFollowUp;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('My account')]
#[IsGranted('ROLE_PROSPECTOR')]
final readonly class ShowOrganizationsToFollowUpController
{
    public function __construct(
        #[Target]
        private QueryHandler $viewWhoToFollowUp,
        private Links $links,
        private ClockInterface $clock,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/me/organizations-to-follow-up', name: 'api_me_organizations_to_follow_up', methods: ['GET'])]
    #[OA\Get(summary: 'Get the organizations of the member\'s account to follow up. An organization is to follow up when a call with it was marked or logged missed, and no exchange was done since. A call still planned is not missed, even once its moment has passed. It is also to follow up when it has neither an exchange to come nor an open to-do, and its last exchange held is at least the given days old, on the member\'s clock. That clock is UTC unless the request gives their time zone')]
    #[OA\Response(response: 200, description: 'The missed calls first, the oldest first, then the organizations quiet for the longest', content: new Model(type: WhoToFollowUpResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a prospector', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'An unknown time zone, or fewer than one quiet day', content: new ProblemContent())]
    public function __invoke(#[CurrentUser] User $user, #[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY, mapWhenEmpty: true)] WhoToFollowUpQuery $query): JsonResponse
    {
        $view = new ViewWhoToFollowUp($user->memberId(), $query->read($this->clock->now()), $query->quietForDays);
        $presenter = new WhoToFollowUpPresenter($this->links, $query->asked(), $view->at, $view->quietForDays);
        $this->viewWhoToFollowUp->__invoke($view, $presenter);

        return $this->jsonResponses->of($presenter->resource);
    }
}
