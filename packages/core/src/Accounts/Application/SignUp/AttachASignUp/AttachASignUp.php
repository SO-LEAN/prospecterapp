<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\AttachASignUp;

/**
 * A super administrator attaches a sign-up to an account that already uses Prospecter: the person who signed up
 * becomes its member, with the given empty profile and the roles they work with.
 */
final readonly class AttachASignUp
{
    /**
     * @param list<string> $roles the roles the person works with (`ROLE_PROSPECTOR`...)
     */
    public function __construct(
        public string $id,
        public string $accountId,
        public string $profileId,
        public array $roles,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
