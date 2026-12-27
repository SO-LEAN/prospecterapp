<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\SearchContactsByTags;

final readonly class SearchContactsByTags
{
    /**
     * @param list<string> $tags as typed; each is written as a tag
     */
    public function __construct(
        public string $memberId,
        public array $tags,
        public ?string $after = null,
        public int $max = 20,
    ) {
    }
}
