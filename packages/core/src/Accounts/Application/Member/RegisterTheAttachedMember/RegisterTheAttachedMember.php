<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\RegisterTheAttachedMember;

/**
 * Registers the person whose sign-up a super administrator attached to an account. They sign in under their sign-up's
 * id, with the password they chose.
 */
final readonly class RegisterTheAttachedMember
{
    /**
     * @param list<string> $roles the roles the member works with (`ROLE_PROSPECTOR`...)
     */
    public function __construct(
        public string $memberId,
        public string $accountId,
        public string $profileId,
        public array $roles,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
