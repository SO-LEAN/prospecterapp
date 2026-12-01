<?php

declare(strict_types=1);

namespace App\Me\Mcp;

use App\Me\MyPlatformsReader;
use App\Security\ToolAccess;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

/**
 * `GET /api/me/platforms`, for an AI (ADR 0163).
 */
#[Adapts('api_me_platforms')]
final readonly class ConsultMyPlatformsTool
{
    public function __construct(private ToolAccess $access, private MyPlatformsReader $myPlatformsReader, private ToolResults $results)
    {
    }

    /**
     * @return array<string, mixed>
     */
    #[McpTool(name: 'get-my-platforms', description: 'Get the member\'s prospecting platforms (LinkedIn, Malt, Free-Work…), in their order: the address that opens each one, and its domain name.', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(): array
    {
        $this->access->denyUnlessGranted('ROLE_USER');

        return $this->results->of($this->myPlatformsReader->read($this->access->member()->memberId()));
    }
}
