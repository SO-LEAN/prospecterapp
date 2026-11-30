<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ConsultContactTags;

final readonly class ConsultContactTags
{
    public function __construct(
        public string $memberId,
        public string $contactId,
    ) {
    }
}
