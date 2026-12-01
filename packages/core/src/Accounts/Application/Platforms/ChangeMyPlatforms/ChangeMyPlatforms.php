<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Platforms\ChangeMyPlatforms;

/**
 * Replaces my prospecting platforms with the given addresses, in their order. Adding, ordering and removing a
 * platform each send the whole list.
 */
final readonly class ChangeMyPlatforms
{
    /**
     * @param list<string> $addresses
     */
    public function __construct(
        public string $memberId,
        public array $addresses,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
