<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\RegisterAMember;

/** A member removed from the account comes back under their own ids (ADR 0075). */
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
