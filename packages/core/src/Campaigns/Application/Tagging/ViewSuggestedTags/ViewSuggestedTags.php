<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewSuggestedTags;

final readonly class ViewSuggestedTags
{
    public function __construct(
        public string $memberId,
    ) {
    }
}
