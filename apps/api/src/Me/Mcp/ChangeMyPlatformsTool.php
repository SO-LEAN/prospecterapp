<?php

declare(strict_types=1);

namespace App\Me\Mcp;

use App\Me\Input\PlatformsInput;
use App\Me\MyPlatformsReader;
use App\Security\ToolAccess;
use App\Shared\CommandBus;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\Accounts\Application\Platforms\ChangeMyPlatforms\ChangeMyPlatforms;
use Symfony\Component\Clock\ClockInterface;

/**
 * `PATCH /api/me/platforms`, for an AI (ADR 0163).
 */
#[Adapts('api_me_change_platforms')]
final readonly class ChangeMyPlatformsTool
{
    public function __construct(
        private ToolAccess $access,
        private ToolInputs $inputs,
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private MyPlatformsReader $myPlatformsReader,
        private ToolResults $results,
    ) {
    }

    /**
     * @param list<string> $platforms the addresses of the member's platforms, in their order; an empty list removes them all
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'set-my-platforms', description: 'Replace the member\'s prospecting platforms with the given addresses, in their order: add, order or remove them. Send the whole list. Returns their platforms.', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: true, openWorldHint: false))]
    public function __invoke(array $platforms): array
    {
        $this->access->denyUnlessGranted('ROLE_USER');
        $input = $this->inputs->valid(new PlatformsInput($platforms));
        $memberId = $this->access->member()->memberId();
        $this->commandBus->dispatch(new ChangeMyPlatforms(
            $memberId,
            $input->platforms ?? throw new \LogicException('Validated platforms are a list'),
            $this->clock->now(),
        ));

        return $this->results->of($this->myPlatformsReader->read($memberId));
    }
}
