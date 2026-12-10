<?php

declare(strict_types=1);

namespace App\Prospecting\Mcp;

use App\Prospecting\Input\EstablishmentSearchQuery;
use App\Prospecting\Presenter\EstablishmentsPresenter;
use App\Security\ToolAccess;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\Prospecting\Application\Organization\FindEstablishments\FindEstablishments;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * `GET /api/establishments`, for an AI (ADR 0163).
 */
#[Adapts('api_establishments_find')]
final readonly class FindEstablishmentsTool
{
    public function __construct(
        private ToolAccess $access,
        private ToolInputs $inputs,
        #[Target]
        private QueryHandler $findEstablishments,
        private ToolResults $results,
    ) {
    }

    /**
     * @param string $name the name of the organization to prospect, as the member knows it
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'search-establishments-by-name', description: 'Search the public company directory for the establishments of a name, before prospecting an organization. Returns each establishment\'s SIRET, its address on one line and in its parts, its activity, and whether it has closed.', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(string $name): array
    {
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $query = $this->inputs->valid(new EstablishmentSearchQuery($name));
        $presenter = new EstablishmentsPresenter();
        $this->findEstablishments->__invoke(new FindEstablishments($query->name), $presenter);

        return $this->results->of($presenter->resource);
    }
}
