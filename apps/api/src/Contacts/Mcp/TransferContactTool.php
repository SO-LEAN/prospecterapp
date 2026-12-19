<?php

declare(strict_types=1);

namespace App\Contacts\Mcp;

use App\Contacts\ContactComposition;
use App\Contacts\Input\TransferInput;
use App\Security\ToolAccess;
use App\Shared\CommandBus;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\Prospecting\Application\Contact\TransferContact\TransferContact;
use Symfony\Component\Clock\ClockInterface;

/**
 * `POST /api/contacts/{id}/transfers`, for an AI (ADR 0163).
 */
#[Adapts('api_contacts_transfer')]
final readonly class TransferContactTool
{
    public function __construct(
        private ToolAccess $access,
        private ToolInputs $inputs,
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private ContactComposition $contactComposition,
        private ToolResults $results,
    ) {
    }

    /**
     * @param string $id          the contact's id
     * @param string $colleagueId the id of the account's member who holds the contact from then on, as get-my-team gives it
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'transfer-contact', description: 'Transfer a contact to attach that your member holds to a colleague of the account. The colleague holds them from then on, with the to-dos still to do. The exchanges your member planned with them stay theirs. An attached contact belongs to the whole account and is not transferred. Returns the contact.', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: false, openWorldHint: false))]
    public function __invoke(string $id, string $colleagueId): array
    {
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $input = $this->inputs->valid(new TransferInput($colleagueId));
        $memberId = $this->access->member()->memberId();
        $this->commandBus->dispatch(new TransferContact(
            prospectorId: $memberId,
            contactId: $id,
            colleagueId: (string) $input->colleagueId,
            executedAt: $this->clock->now(),
        ));

        return $this->results->of($this->contactComposition->read($memberId, $id));
    }
}
