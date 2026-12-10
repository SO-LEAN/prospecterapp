<?php

declare(strict_types=1);

namespace App\Contacts\Mcp;

use App\Contacts\ProposedOrganizationPresenter;
use App\Security\ToolAccess;
use App\Security\User;
use App\Shared\Links;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\Prospecting\Application\Contact\ProposeOrganizationToAttach\ProposeOrganizationToAttach;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * `GET /api/contacts/{id}/proposed-organization`, for an AI (ADR 0163).
 */
#[Adapts('api_contacts_proposed_organization')]
final readonly class ShowProposedOrganizationTool
{
    public function __construct(private ToolAccess $access, #[Target] private QueryHandler $proposeOrganizationToAttach, private Links $links, private ToolResults $results)
    {
    }

    /**
     * @param string $id the id of the contact to attach
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'get-proposed-organization', description: 'Get the organization proposed for a contact who is not attached yet, from their e-mail\'s domain. It needs the right to manage personal data.', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(string $id): array
    {
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $this->access->denyUnlessGranted(User::PERSONAL_DATA);

        $presenter = new ProposedOrganizationPresenter($this->links);
        $this->proposeOrganizationToAttach->__invoke(new ProposeOrganizationToAttach($this->access->member()->memberId(), $id), $presenter);

        return $this->results->of($presenter->resource);
    }
}
