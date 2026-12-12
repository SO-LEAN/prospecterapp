<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member;

/**
 * My team: the members of my account, in the order they were registered, and what I may do on it.
 */
final readonly class MyTeam
{
    /**
     * @param list<Teammate> $members
     * @param list<string>   $teamIntents the names of what I may do on my team: RegisterAMember
     */
    public function __construct(
        public array $members,
        public array $teamIntents,
    ) {
    }
}
