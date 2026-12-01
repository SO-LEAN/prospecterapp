<?php

declare(strict_types=1);

namespace App\Connectors\Mcp;

use App\Connectors\MyConnectionsReader;
use App\Security\ToolAccess;
use App\Shared\CommandBus;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\Connectors\Application\Connection\CheckMyConnection\CheckMyConnection;
use Symfony\Component\Clock\ClockInterface;

/**
 * `POST /api/me/connections/checks`, for an AI (ADR 0163).
 */
#[Adapts('api_me_connections_check')]
final readonly class CheckMyConnectionsTool
{
    public function __construct(
        private ToolAccess $access,
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private MyConnectionsReader $myConnectionsReader,
        private ToolResults $results,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    #[McpTool(name: 'check-my-connections', description: 'Ask the providers (Google) whether the member\'s connections still work. When a provider refuses a connection\'s access, the connection is then to reconnect, and the screen shows it. Returns their connections.', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: true, openWorldHint: true))]
    public function __invoke(): array
    {
        $this->access->denyUnlessGranted('ROLE_USER');
        $memberId = $this->access->member()->memberId();
        foreach ($this->myConnectionsReader->read($memberId)->connections as $connection) {
            $this->commandBus->dispatch(new CheckMyConnection($memberId, $connection->provider, $this->clock->now()));
        }

        return $this->results->of($this->myConnectionsReader->read($memberId));
    }
}
