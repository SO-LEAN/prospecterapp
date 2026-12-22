<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Contract\Service\WhichOrganizationsCarryTheseTags;

final readonly class WhichOrganizationsCarryTheseTags
{
    /**
     * @param list<string> $tags as typed; each is written as a tag
     */
    public function __construct(
        public string $accountId,
        public array $tags,
    ) {
    }
}
