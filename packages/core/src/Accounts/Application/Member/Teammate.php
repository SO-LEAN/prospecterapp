<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member;

/**
 * A member of my account, as my team shows them: their ids and their roles. Their name and e-mail are in their profile,
 * which PersonalData keeps under their person id.
 */
final readonly class Teammate
{
    /**
     * @param list<string> $roles   their roles' values: ROLE_USER, ROLE_PROSPECTOR...
     * @param list<string> $intents the names of what I may do on them: ChangeAMembersRoles
     */
    public function __construct(
        public string $memberId,
        public string $personId,
        public array $roles,
        public array $intents = [],
    ) {
    }
}
