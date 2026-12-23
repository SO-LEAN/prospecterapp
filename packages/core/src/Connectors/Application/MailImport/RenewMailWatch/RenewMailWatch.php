<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\MailImport\RenewMailWatch;

/**
 * A watch lasts a week at the provider, so the platform renews every active import's watch each day (ADR 0154).
 * No member sends this command.
 */
final readonly class RenewMailWatch
{
    public function __construct(
        public string $memberId,
        public string $provider,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
