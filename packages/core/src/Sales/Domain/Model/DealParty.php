<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

/**
 * An organization an opportunity names, with the name Prospecting gave it when the opportunity was opened or revised.
 * The opportunity shows that name once the account no longer prospects the organization (ADR 0263).
 */
final readonly class DealParty
{
    public function __construct(
        public OrganizationId $id,
        public string $name,
    ) {
    }
}
