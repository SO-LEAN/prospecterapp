<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\RegisterAMember;

/**
 * An administrator invites a person into their account, with the email they sign in with. A newcomer is registered
 * under the given ids; a member removed from the account comes back under their own (ADR 0075).
 */
final readonly class RegisterAMember
{
    /**
     * @param list<string> $roles the roles the member works with (`ROLE_PROSPECTOR`...)
     */
    public function __construct(
        public string $administratorId,
        public string $id,
        public string $profileId,
        public string $loginEmail,
        public array $roles,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
