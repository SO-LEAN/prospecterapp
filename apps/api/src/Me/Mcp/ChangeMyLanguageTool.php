<?php

declare(strict_types=1);

namespace App\Me\Mcp;

use App\Me\Input\LanguageInput;
use App\Me\MyAccountComposition;
use App\Security\ToolAccess;
use App\Shared\CommandBus;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\Accounts\Application\Member\ChangeMyLanguage\ChangeMyLanguage;
use Symfony\Component\Clock\ClockInterface;

#[Adapts('api_me_change_language')]
final readonly class ChangeMyLanguageTool
{
    public function __construct(
        private ToolAccess $access,
        private ToolInputs $inputs,
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private MyAccountComposition $myAccount,
        private ToolResults $results,
    ) {
    }

    /**
     * @param string $language the code of the language: fr for French, en for English
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'set-my-language', description: 'Choose the language the member uses Prospecter in, on every device: French (fr) or English (en). Returns their account.', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: true, openWorldHint: false))]
    public function __invoke(string $language): array
    {
        $this->access->denyUnlessGranted('ROLE_USER');
        $input = $this->inputs->valid(new LanguageInput($language));
        $memberId = $this->access->member()->memberId();
        $this->commandBus->dispatch(new ChangeMyLanguage(
            memberId: $memberId,
            language: $input->language ?? throw new \LogicException('A validated language is given'),
            executedAt: $this->clock->now(),
        ));

        return $this->results->of($this->myAccount->read($memberId));
    }
}
