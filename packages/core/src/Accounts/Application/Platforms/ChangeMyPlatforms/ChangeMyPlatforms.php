<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Platforms\ChangeMyPlatforms;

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
