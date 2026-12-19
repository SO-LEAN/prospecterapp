<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewSuggestedTags;

use Prospecter\Core\Campaigns\Application\Tagging\SuggestedTags;

final class KeptSuggestedTags implements ViewSuggestedTagsOutput
{
    public private(set) ?SuggestedTags $suggested = null;

    public function present(SuggestedTags $suggested): void
    {
        $this->suggested = $suggested;
    }
}
