<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewContactTags;

use Prospecter\Core\Campaigns\Application\Port\ContactTagsRetriever;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Port\Taggers;
use Prospecter\Core\Campaigns\Domain\Service\TaggableHolders;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ViewContactTagsHandler implements QueryHandler
{
    public function __construct(
        private ContactTagsRetriever $contactTagsRetriever,
        private Taggers $taggers,
        private TaggableHolders $holders,
    ) {
    }

    public function __invoke(ViewContactTags $query, ViewContactTagsOutput $output): void
    {
        $accountId = $this->taggers->accountOf(new MemberId($query->memberId));
        $contact = [new ContactId($query->contactId)];
        $this->holders->ensureContactsOf($accountId, $contact);
        $output->present($this->contactTagsRetriever->sourcesOf($accountId, $contact)[0]);
    }
}
