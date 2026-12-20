<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\RequireTwoFactor;

/**
 * An administrator requires every member of their account to sign in with a second factor, or stops requiring it.
 */
final readonly class RequireTwoFactor
{
    public function __construct(
        public string $memberId,
        public bool $required,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
