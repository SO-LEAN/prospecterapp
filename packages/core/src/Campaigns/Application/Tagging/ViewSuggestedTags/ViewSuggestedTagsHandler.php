<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewSuggestedTags;

use Prospecter\Core\Campaigns\Application\Port\TagsRetriever;
use Prospecter\Core\Campaigns\Domain\Port\Taggers;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The tags proposed to the member's account: the predefined tags, then the tags its organizations and contacts carry. A
 * tag that nothing carries any more is no longer proposed (ADR 0138). It also proposes the automatic tags to search the
 * contacts and the organizations by (ADR 0142).
 */
final readonly class ViewSuggestedTagsHandler implements QueryHandler
{
    public function __construct(
        private TagsRetriever $tagsRetriever,
        private Taggers $taggers,
    ) {
    }

    public function __invoke(ViewSuggestedTags $query, ViewSuggestedTagsOutput $output): void
    {
        $output->present($this->tagsRetriever->suggestedIn($this->taggers->accountOf(new MemberId($query->memberId))));
    }
}
