<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\ChangeAMembersRoles;

final readonly class ChangeAMembersRoles
{
    /**
     * @param list<string> $roles the roles the member works with from now on (`ROLE_PROSPECTOR`...)
     */
    public function __construct(
        public string $administratorId,
        public string $memberId,
        public array $roles,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
