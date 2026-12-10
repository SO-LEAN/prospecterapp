<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\WhichContactsOthersHold;

use Prospecter\Core\Prospecting\Application\Port\ContactsToAttachRetriever;
use Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold\WhichContactsOthersHold;
use Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold\WhichContactsOthersHoldOutput;
use Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold\WhichContactsOthersHoldService;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Until a contact is attached, only the member who met them deals with them (ADR 0146). A list tells the other members
 * who holds them, so that they do not try a gesture that is refused.
 */
final readonly class WhichContactsOthersHoldHandler implements QueryHandler, WhichContactsOthersHoldService
{
    public function __construct(private ContactsToAttachRetriever $contactsToAttachRetriever, private Prospectors $prospectors)
    {
    }

    public function __invoke(WhichContactsOthersHold $query, WhichContactsOthersHoldOutput $output): void
    {
        $asker = $this->prospectors->prospectorFrom(new MemberId($query->memberId));
        $holders = $this->contactsToAttachRetriever->holdersOf(array_map(static fn (string $id): ContactId => new ContactId($id), $query->personIds), $asker->accountId);
        $heldByOthers = array_filter($holders, static fn (MemberId $holder): bool => !$holder->equals($asker->id));

        $output->present(array_map(static fn (MemberId $holder): string => $holder->value, $heldByOthers));
    }
}
