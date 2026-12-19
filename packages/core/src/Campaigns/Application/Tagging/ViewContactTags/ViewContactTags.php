<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewContactTags;

final readonly class ViewContactTags
{
    public function __construct(
        public string $memberId,
        public string $contactId,
    ) {
    }
}
