<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewSuggestedTags;

use Prospecter\Core\Campaigns\Application\Tagging\SuggestedTags;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewSuggestedTagsOutput extends OutputPort
{
    public function present(SuggestedTags $suggested): void;
}
