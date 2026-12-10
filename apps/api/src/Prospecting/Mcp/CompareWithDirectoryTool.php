<?php

declare(strict_types=1);

namespace App\Prospecting\Mcp;

use App\Prospecting\OrganizationResolver;
use App\Prospecting\OrganizationVoter;
use App\Prospecting\Presenter\DirectoryComparisonPresenter;
use App\Security\ToolAccess;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory\CompareWithDirectory;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * `GET /api/organizations/{id}/directory-comparison`, for an AI (ADR 0163).
 */
#[Adapts('api_organizations_directory_comparison')]
final readonly class CompareWithDirectoryTool
{
    public function __construct(
        private ToolAccess $access,
        private OrganizationResolver $organizations,
        #[Target]
        private QueryHandler $compareWithDirectory,
        private ToolResults $results,
    ) {
    }

    /**
     * @param string  $id    the id of the organization
     * @param ?string $siret the SIRET of the establishment to compare it with, 14 digits. Leave it out to use the organization's own SIRET
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'get-directory-comparison', description: 'Compare an organization, field by field, with its establishment in the public company directory: its corporate name, legal form, SIRET and address. Each field comes with the organization\'s value, the directory\'s, and their difference (none, caseOnly, toAdd, toReplace). Then take the fields you choose with update-organization-from-directory.', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(string $id, ?string $siret = null): array
    {
        $organization = $this->organizations->read($id);
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $this->access->denyUnlessGranted(OrganizationVoter::ACCESS, $organization);
        $presenter = new DirectoryComparisonPresenter();
        $this->compareWithDirectory->__invoke(new CompareWithDirectory($organization->id, $siret), $presenter);

        return $this->results->of($presenter->resource);
    }
}
