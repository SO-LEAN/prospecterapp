<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewContactToAttach;

use Prospecter\Core\Prospecting\Application\Port\ContactsToAttachRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ViewContactToAttachHandler implements QueryHandler
{
    public function __construct(private ContactsToAttachRetriever $contactsToAttachRetriever)
    {
    }

    public function __invoke(ViewContactToAttach $query, ViewContactToAttachOutput $output): void
    {
        $output->present($this->contactsToAttachRetriever->findHeldBy(new MemberId($query->prospectorId), new ContactId($query->personId)));
    }
}
