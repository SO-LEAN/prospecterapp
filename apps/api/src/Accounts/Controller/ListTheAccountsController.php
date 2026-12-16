<?php

declare(strict_types=1);

namespace App\Accounts\Controller;

use App\Accounts\AccountListPresenter;
use App\Accounts\Input\AccountListQuery;
use App\Accounts\Resource\AccountListResource;
use App\Security\User;
use App\Shared\JsonResponses;
use App\Shared\Links;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Accounts\Application\Account\ListTheAccounts\ListTheAccounts;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Sign-ups')]
#[IsGranted(User::SUPER_ADMIN)]
final readonly class ListTheAccountsController
{
    /** The accounts in a slice. */
    private const int SLICE = 50;

    public function __construct(
        #[Target]
        private QueryHandler $listTheAccounts,
        private Links $links,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/accounts', name: 'api_accounts_list', methods: ['GET'])]
    #[OA\Get(summary: 'List the accounts of the organizations that use Prospecter, the newest first, to attach a sign-up to one')]
    #[OA\Response(response: 200, description: 'A slice of the accounts, the next one at the link next', content: new Model(type: AccountListResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a super administrator', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'A cursor longer than 200 characters', content: new ProblemContent())]
    public function __invoke(#[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY)] AccountListQuery $query = new AccountListQuery()): JsonResponse
    {
        $presenter = new AccountListPresenter($this->links);
        $this->listTheAccounts->__invoke(new ListTheAccounts($query->after, self::SLICE), $presenter);

        return $this->jsonResponses->of($presenter->resource);
    }
}
