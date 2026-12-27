<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance;

/**
 * The command a reaction to an account's opening sends for each organization it prospects (ProspectEachOnTheOpening).
 */
final readonly class ProspectOnTheOpening
{
    public function __construct(
        public string $accountId,
        public string $founderId,
        public string $organizationId,
        public string $name,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
