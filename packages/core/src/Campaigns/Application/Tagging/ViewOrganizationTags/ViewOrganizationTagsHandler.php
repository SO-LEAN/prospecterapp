<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewOrganizationTags;

use Prospecter\Core\Campaigns\Application\Port\TagsRetriever;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\Campaigns\Domain\Port\Taggers;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ViewOrganizationTagsHandler implements QueryHandler
{
    public function __construct(
        private TagsRetriever $tagsRetriever,
        private Taggers $taggers,
    ) {
    }

    public function __invoke(ViewOrganizationTags $query, ViewOrganizationTagsOutput $output): void
    {
        $accountId = $this->taggers->accountOf(new MemberId($query->memberId));
        $organizations = array_map(static fn (string $organization): OrganizationId => new OrganizationId($organization), $query->organizationIds);
        $output->present($this->tagsRetriever->sourcesOfOrganizations($accountId, $organizations));
    }
}
