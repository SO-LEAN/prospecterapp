<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Service\ViewMembers;

/** A single member is a set of one (ADR 0089). */
final readonly class ViewMembers
{
    /**
     * @param list<string> $memberIds
     */
    public function __construct(
        public array $memberIds,
    ) {
    }
}
