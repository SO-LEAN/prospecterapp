<?php

declare(strict_types=1);

namespace App\Connectors\Mcp;

use App\Connectors\Input\MailCatchUpInput;
use App\Prospecting\OrganizationResolver;
use App\Prospecting\OrganizationVoter;
use App\Security\ToolAccess;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\Mcp\Adapts;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Capability\Attribute\Schema;
use Prospecter\Core\Connectors\Application\MailImport\CatchUpMailHistory\CatchUpMailHistory;
use Symfony\Component\Clock\ClockInterface;

/**
 * `POST /api/organizations/{id}/gmail-reimports`, for an AI (ADR 0163).
 */
#[Adapts('api_organizations_reimport_gmail')]
final readonly class CatchUpOrganizationGmailTool
{
    public function __construct(
        private ToolAccess $access,
        private OrganizationResolver $organizations,
        private CommandBus $commandBus,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param string $id the organization's id. The organization has an e-mail of its own
     */
    #[McpTool(name: 'catch-up-organization-emails', description: 'Reimport the e-mails that the member\'s Gmail mailbox exchanged with an organization\'s own address over the period the member chooses: the last 12, 24 or 36 months, or the whole mailbox. It takes the 200 newest of that period. The member\'s e-mail import must be active, and the member must be allowed to manage personal data. Returns nothing: the e-mails reach the organization\'s timeline a moment later.', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: true, openWorldHint: true))]
    public function __invoke(
        string $id,
        #[Schema(definition: ['type' => 'string', 'enum' => MailCatchUpInput::PERIODS, 'description' => 'How far back to read: last12Months, last24Months, last36Months or wholeMailbox.'])]
        string $period,
    ): void {
        $organization = $this->organizations->read($id);
        $this->access->denyUnlessGranted('ROLE_USER');
        $this->access->denyUnlessGranted(OrganizationVoter::ACCESS, $organization);
        $this->access->denyUnlessGranted(User::PERSONAL_DATA);
        $this->commandBus->dispatch(CatchUpMailHistory::ofOrganization($this->access->member()->memberId(), $organization->id, $period, $this->clock->now()));
    }
}
