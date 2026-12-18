<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Contract\Service\WhichOrganizationsCarryTheseTags;

/**
 * Which of an account's prospected organizations carry every chosen tag, put by hand, set by where they are or by their
 * prospecting status (ADR 0089, 0142, 0217). A client uses it to list them its own way.
 */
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
