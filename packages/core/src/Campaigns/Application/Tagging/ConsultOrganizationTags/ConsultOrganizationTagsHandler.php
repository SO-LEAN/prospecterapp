<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ConsultOrganizationTags;

use Prospecter\Core\Campaigns\Application\Port\TagsRetriever;
use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Model\Locality;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\Campaigns\Domain\Port\Taggers;
use Prospecter\Core\Campaigns\Domain\Service\TaggableHolders;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The tags of organizations that the member's account prospects: the tags put by hand, and the automatic tags for
 * where each one is (ADR 0142). `ConsultContactTags` gives the contacts' tags.
 */
final readonly class ConsultOrganizationTagsHandler implements QueryHandler
{
    public function __construct(
        private TagsRetriever $tagsRetriever,
        private Taggers $taggers,
        private TaggableHolders $holders,
    ) {
    }

    public function __invoke(ConsultOrganizationTags $query, ConsultOrganizationTagsOutput $output): void
    {
        $accountId = $this->taggers->accountOf(new MemberId($query->memberId));
        $organizations = array_map(static fn (string $organization): OrganizationId => new OrganizationId($organization), $query->organizationIds);
        $this->holders->ensureProspectedBy($accountId, $organizations);
        $output->present(array_map(fn (OrganizationId $organization): OrganizationTagsResponse => $this->tagsOf($accountId, $organization), $organizations));
    }

    private function tagsOf(AccountId $accountId, OrganizationId $organizationId): OrganizationTagsResponse
    {
        $holder = Holder::organization($organizationId);
        $automatic = Locality::read($this->tagsRetriever->localityOf($accountId, $organizationId))->geographicTags();

        return new OrganizationTagsResponse($organizationId->value, $this->tagsRetriever->of($accountId, $holder), array_map(strval(...), $automatic));
    }
}
