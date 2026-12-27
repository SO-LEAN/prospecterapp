<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\KeepExchangeFact;

final readonly class KeepExchangeFact
{
    /**
     * @param string|null $status `planned`, `done`, `missed` or `cancelled`
     */
    public function __construct(
        public string $accountId,
        public string $exchangeId,
        public int $revision,
        public bool $present,
        public ?string $status,
        public ?\DateTimeImmutable $notedAt,
    ) {
    }
}
