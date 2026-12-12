<?php

declare(strict_types=1);

namespace App\Me\Mcp;

use App\Me\MyTeamComposition;
use App\Security\ToolAccess;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

/**
 * `GET /api/me/team`, for an AI (ADR 0163).
 */
#[Adapts('api_me_team')]
final readonly class ConsultMyTeamTool
{
    public function __construct(private ToolAccess $access, private MyTeamComposition $myTeamComposition, private ToolResults $results)
    {
    }

    /**
     * @return array<string, mixed>
     */
    #[McpTool(name: 'get-my-team', description: 'Get the members of the member\'s account, in the order they were registered: each one\'s name, e-mail, picture and roles (prospector, personalData, administrator), as the member may read them.', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(): array
    {
        $this->access->denyUnlessGranted('ROLE_USER');

        return $this->results->of($this->myTeamComposition->read($this->access->member()->memberId()));
    }
}
